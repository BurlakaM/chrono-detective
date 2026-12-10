import { describe, expect, it, vi, type Mock } from 'vitest'
import { ApiError, type GameApi } from '../src/api/client'
import type { CaseView, Evidence, Testimony } from '../src/api/types'
import { createGame } from '../src/state/game'

const file = {
  title: 'The Stopped Clock',
  start: '08:00',
  end: '24:00',
  locations: [{ id: 'library', name: 'Library' }],
  people: [
    { id: 'matvii', name: 'Matvii' },
    { id: 'olena', name: 'Olena' },
  ],
  victimId: 'matvii',
  crimeLocationId: 'workshop',
  crimeTime: '21:15',
  trace: null,
}
const view = (status: CaseView['status']): CaseView => ({
  id: 'c1',
  status,
  inspectionsLeft: 15,
  accusedId: null,
  caseFile: status === 'preparing' ? null : file,
})
const noEvidence: Evidence = { inspections: [], observations: [] }

function memory(): Pick<Storage, 'getItem' | 'setItem' | 'removeItem'> {
  const data = new Map<string, string>()
  return {
    getItem: (k) => data.get(k) ?? null,
    setItem: (k, v) => void data.set(k, v),
    removeItem: (k) => void data.delete(k),
  }
}

type Mocks = Record<keyof GameApi, Mock>

function setup(overrides: Partial<Mocks> = {}) {
  const api: Mocks = {
    registerPlayer: vi.fn().mockResolvedValue('token-1'),
    requestCase: vi.fn().mockResolvedValue(view('preparing')),
    getCase: vi.fn().mockResolvedValue(view('open')),
    getEvidence: vi.fn().mockResolvedValue(noEvidence),
    inspect: vi.fn().mockResolvedValue(noEvidence),
    ask: vi.fn(),
    accuse: vi.fn(),
    subscription: vi.fn().mockResolvedValue({ hubUrl: '/h', topic: '/t', token: 'x' }),
    branches: vi.fn().mockResolvedValue({ branches: [], branchesLeft: 2 }),
    createBranch: vi.fn(),
    branchEvidence: vi.fn().mockResolvedValue(noEvidence),
    inspectInBranch: vi.fn(),
    ...overrides,
  }
  const listen = vi.fn().mockReturnValue(() => {})
  const storage = memory()
  const game = createGame({ makeApi: () => api as unknown as GameApi, storage, listen, pollMs: 10_000 })
  return { api, listen, storage, game }
}

describe('game state', () => {
  it('registers a player, requests a case and opens it', async () => {
    const { api, game, listen } = setup()

    await game.start()

    expect(api.registerPlayer).toHaveBeenCalledOnce()
    expect(listen).toHaveBeenCalledOnce()
    expect(game.view.value?.status).toBe('open')
    expect(game.selectedHour.value).toBe('08:00')
  })

  it('refreshes when Mercure announces the case is open', async () => {
    const { api, game, listen } = setup({ getCase: vi.fn().mockResolvedValue(view('preparing')) })
    await game.start()
    expect(game.isOpen.value).toBe(false)

    api.getCase.mockResolvedValue(view('open'))
    const onData = listen.mock.calls[0]?.[1] as (data: string) => void
    onData('{"type":"case.opened"}')
    await vi.waitFor(() => expect(game.isOpen.value).toBe(true))
  })

  it('keeps the thread, pins revealed facts once and persists them', async () => {
    const testimony: Testimony = {
      personId: 'olena',
      reply: 'I saw Taras.',
      mood: 'calm',
      degraded: false,
      revealedFacts: [{ id: 'olena-1', time: '19:00', locationId: 'library', text: 'x', summary: 'y' }],
    }
    const { game, storage } = setup({ ask: vi.fn().mockResolvedValue(testimony) })
    await game.start()
    game.witnessId.value = 'olena'

    await game.ask('Whom did you see?')
    await game.ask('Anyone else?')

    expect(game.chats.olena?.map((m) => m.from)).toEqual(['player', 'witness', 'player', 'witness'])
    expect(game.pinned.value).toHaveLength(1)
    expect(storage.getItem('chrono.state.v1')).toContain('olena-1')
  })

  it('drops the unanswered question and shows the error when asking fails', async () => {
    const { game } = setup({ ask: vi.fn().mockRejectedValue(new ApiError('Service unavailable', 503)) })
    await game.start()
    game.witnessId.value = 'olena'

    await game.ask('Hello?')

    expect(game.chats.olena).toEqual([])
    expect(game.error.value).toBe('Service unavailable')
    expect(game.thinking.value).toBe(false)
  })

  it('forgets the token after 401 so the next start registers again', async () => {
    const { game } = setup({ getCase: vi.fn().mockRejectedValue(new ApiError('no', 401)) })

    await game.start()

    expect(game.token.value).toBeNull()
  })

  it('stores the verdict after an accusation', async () => {
    const closed = { ...view('solved'), accusedId: 'olena' }
    const { game } = setup({ accuse: vi.fn().mockResolvedValue(closed) })
    await game.start()

    await game.accuse('olena')

    expect(game.isClosed.value).toBe(true)
  })
  it('creates a branch, waits for the world and then inspects inside it', async () => {
    const pending = { id: 'b1', personId: 'olena', locationId: 'library', time: '21:15', ready: false }
    const branchSeen: Evidence = {
      inspections: [{ locationId: 'workshop', hour: '21:00' }],
      observations: [{ time: '21:15', locationId: 'workshop', personId: 'matvii', activity: null }],
    }
    const { api, game, listen } = setup({
      createBranch: vi.fn().mockResolvedValue({ branches: [pending], branchesLeft: 1 }),
      inspectInBranch: vi.fn().mockResolvedValue(branchSeen),
    })
    await game.start()

    await game.intervene({ personId: 'olena', locationId: 'library', time: '21:15' })
    expect(game.branches.value).toEqual([pending])
    expect(game.branchesLeft.value).toBe(1)

    api.branches.mockResolvedValue({ branches: [{ ...pending, ready: true }], branchesLeft: 1 })
    const onData = listen.mock.calls[0]?.[1] as (data: string) => void
    onData('{"type":"branch.ready","branchId":"b1"}')
    await vi.waitFor(() => expect(game.branches.value[0]?.ready).toBe(true))

    api.branchEvidence.mockResolvedValue(branchSeen) // the server already knows about the inspection
    game.activeBranchId.value = 'b1'
    game.selectedLocation.value = 'workshop'
    game.selectedHour.value = '21:00'
    await game.inspect()

    expect(api.inspectInBranch).toHaveBeenCalledWith('c1', 'b1', 'workshop', '21:00')
    expect(game.currentEvidence.value).toEqual(branchSeen)
    expect(game.evidence.value).toEqual(noEvidence)
  })

  it('forgets branches when a new case starts', async () => {
    const { game } = setup({ branches: vi.fn().mockResolvedValue({ branches: [{ id: 'b1', personId: 'olena', locationId: 'library', time: '21:15', ready: true }], branchesLeft: 1 }) })
    await game.start()
    game.activeBranchId.value = 'b1'

    game.leave()

    expect(game.branches.value).toEqual([])
    expect(game.activeBranchId.value).toBeNull()
  })
})
