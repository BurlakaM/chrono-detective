import { describe, expect, it, vi, type Mock } from 'vitest'
import { ApiError, type GameApi } from '../src/api/client'
import type { CaseView, Evidence, Testimony } from '../src/api/types'
import { createGame } from '../src/state/game'

const file = {
  title: 'Зупинений годинник',
  start: '08:00',
  end: '24:00',
  locations: [{ id: 'library', name: 'Бібліотека' }],
  people: [
    { id: 'matvii', name: 'Матвій' },
    { id: 'olena', name: 'Олена' },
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
      reply: 'Бачила Тараса.',
      mood: 'calm',
      degraded: false,
      revealedFacts: [{ id: 'olena-1', time: '19:00', locationId: 'library', text: 'x', summary: 'y' }],
    }
    const { game, storage } = setup({ ask: vi.fn().mockResolvedValue(testimony) })
    await game.start()
    game.witnessId.value = 'olena'

    await game.ask('Кого бачила?')
    await game.ask('А ще?')

    expect(game.chats.olena?.map((m) => m.from)).toEqual(['player', 'witness', 'player', 'witness'])
    expect(game.pinned.value).toHaveLength(1)
    expect(storage.getItem('chrono.state.v1')).toContain('olena-1')
  })

  it('drops the unanswered question and shows the error when asking fails', async () => {
    const { game } = setup({ ask: vi.fn().mockRejectedValue(new ApiError('Сервіс недоступний', 503)) })
    await game.start()
    game.witnessId.value = 'olena'

    await game.ask('Привіт?')

    expect(game.chats.olena).toEqual([])
    expect(game.error.value).toBe('Сервіс недоступний')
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
})
