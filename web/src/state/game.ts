import { computed, reactive, ref } from 'vue'
import { ApiError, type GameApi } from '../api/client'
import type { Branch, CaseView, Evidence, Intervention, RevealedFact, Subscription } from '../api/types'
import { hoursBetween } from '../lib/time'

export interface ChatMessage {
  from: 'player' | 'witness'
  text: string
  mood?: string
  degraded?: boolean
}

export interface PinnedFact extends RevealedFact {
  personId: string
}

interface Persisted {
  token: string | null
  caseId: string | null
  chats: Record<string, ChatMessage[]>
  pinned: PinnedFact[]
}

export interface GameDeps {
  /** Creates a client; the token comes from the game state. */
  makeApi: (token: () => string | null) => GameApi
  storage: Pick<Storage, 'getItem' | 'setItem' | 'removeItem'>
  listen: (subscription: Subscription, onData: (data: string) => void) => () => void
  /** Fallback polling interval while the case is being prepared. */
  pollMs?: number
}

const KEY = 'chrono.state.v1'
const EMPTY: Persisted = { token: null, caseId: null, chats: {}, pinned: [] }

function load(storage: GameDeps['storage']): Persisted {
  try {
    const raw = storage.getItem(KEY)
    return raw === null ? { ...EMPTY } : { ...EMPTY, ...(JSON.parse(raw) as Partial<Persisted>) }
  } catch {
    return { ...EMPTY }
  }
}

export function createGame(deps: GameDeps) {
  const saved = load(deps.storage)
  const token = ref<string | null>(saved.token)
  const api = deps.makeApi(() => token.value)
  const caseId = ref<string | null>(saved.caseId)
  const view = ref<CaseView | null>(null)
  const evidence = ref<Evidence>({ inspections: [], observations: [] })
  const chats = reactive<Record<string, ChatMessage[]>>(saved.chats)
  const pinned = ref<PinnedFact[]>(saved.pinned)
  const selectedLocation = ref<string | null>(null)
  const selectedHour = ref<string | null>(null)
  const witnessId = ref<string | null>(null)
  const branches = ref<Branch[]>([])
  const branchesLeft = ref(0)
  const branchEvidence = reactive<Record<string, Evidence>>({})
  /** Which timeline is on screen: null means the main one. */
  const activeBranchId = ref<string | null>(null)
  const busy = ref(false)
  const thinking = ref(false)
  const error = ref<string | null>(null)

  let stopListening: (() => void) | null = null
  let poller: ReturnType<typeof setInterval> | null = null

  const caseFile = computed(() => view.value?.caseFile ?? null)
  const hours = computed(() => (caseFile.value ? hoursBetween(caseFile.value.start, caseFile.value.end) : []))
  const activeBranch = computed(() => branches.value.find((b) => b.id === activeBranchId.value) ?? null)
  const currentEvidence = computed<Evidence>(() =>
    activeBranchId.value === null ? evidence.value : (branchEvidence[activeBranchId.value] ?? { inspections: [], observations: [] }),
  )
  const isOpen = computed(() => view.value?.status === 'open')
  const isClosed = computed(() => view.value?.status === 'solved' || view.value?.status === 'failed')

  function persist(): void {
    const data: Persisted = { token: token.value, caseId: caseId.value, chats: { ...chats }, pinned: pinned.value }
    deps.storage.setItem(KEY, JSON.stringify(data))
  }

  function fail(e: unknown): void {
    error.value = e instanceof ApiError ? e.message : 'Something went wrong.'
    if (e instanceof ApiError && e.status === 401) {
      token.value = null
      persist()
    }
  }

  async function guarded<T>(action: () => Promise<T>): Promise<T | undefined> {
    error.value = null
    busy.value = true
    try {
      return await action()
    } catch (e) {
      fail(e)
      return undefined
    } finally {
      busy.value = false
    }
  }

  function stopWaiting(): void {
    stopListening?.()
    stopListening = null
    if (poller !== null) clearInterval(poller)
    poller = null
  }

  async function refresh(): Promise<void> {
    if (caseId.value === null) return
    try {
      view.value = await api.getCase(caseId.value)
      if (view.value.status !== 'preparing') {
        if (selectedHour.value === null) selectedHour.value = hours.value[0] ?? null
        evidence.value = await api.getEvidence(caseId.value)
        await refreshBranches(caseId.value)
      }
      syncWaiting()
    } catch (e) {
      fail(e)
    }
  }

  async function refreshBranches(id: string): Promise<void> {
    const result = await api.branches(id)
    branches.value = result.branches
    branchesLeft.value = result.branchesLeft
    for (const branch of result.branches) {
      if (branch.ready) branchEvidence[branch.id] = await api.branchEvidence(id, branch.id)
    }
  }

  /** Wait for world while the case is being prepared or a branch is still being played. */
  function needsWaiting(): boolean {
    return view.value?.status === 'preparing' || branches.value.some((b) => !b.ready)
  }

  function syncWaiting(): void {
    if (needsWaiting()) void waitForWorld()
    else stopWaiting()
  }

  /** Waits for the world to answer: Mercure, plus polling to be safe. */
  async function waitForWorld(): Promise<void> {
    const id = caseId.value
    if (id === null || poller !== null) return
    poller = setInterval(() => void refresh(), deps.pollMs ?? 2000)
    try {
      const subscription = await api.subscription(id)
      stopListening = deps.listen(subscription, () => void refresh())
    } catch {
      // polling is enough without Mercure
    }
  }

  async function ensurePlayer(): Promise<void> {
    if (token.value === null) {
      token.value = await api.registerPlayer()
      persist()
    }
  }

  async function start(): Promise<void> {
    await guarded(async () => {
      await ensurePlayer()
      stopWaiting()
      chats_reset()
      view.value = await api.requestCase()
      caseId.value = view.value.id
      evidence.value = { inspections: [], observations: [] }
      selectedLocation.value = null
      selectedHour.value = null
      witnessId.value = null
      resetBranches()
      persist()
      await waitForWorld()
      await refresh()
    })
  }

  function resetBranches(): void {
    branches.value = []
    branchesLeft.value = 0
    activeBranchId.value = null
    for (const key of Object.keys(branchEvidence)) delete branchEvidence[key]
  }

  function chats_reset(): void {
    for (const key of Object.keys(chats)) delete chats[key]
    pinned.value = []
  }

  async function resume(): Promise<void> {
    if (caseId.value === null || token.value === null) return
    await guarded(async () => {
      await refresh()
    })
  }

  async function inspect(): Promise<void> {
    if (caseId.value === null || selectedLocation.value === null || selectedHour.value === null) return
    const id = caseId.value
    const branchId = activeBranchId.value
    const place = selectedLocation.value
    const hour = selectedHour.value
    const result = await guarded(() =>
      branchId === null ? api.inspect(id, place, hour) : api.inspectInBranch(id, branchId, place, hour),
    )
    if (result) {
      if (branchId === null) evidence.value = result
      else branchEvidence[branchId] = result
      await refresh()
    }
  }

  /** Intervention in the past: world forks the timeline and lives it to the end of the day. */
  async function intervene(intervention: Intervention): Promise<void> {
    const id = caseId.value
    if (id === null) return
    const result = await guarded(() => api.createBranch(id, intervention))
    if (result) {
      branches.value = result.branches
      branchesLeft.value = result.branchesLeft
      syncWaiting()
    }
  }

  async function ask(question: string): Promise<void> {
    const id = caseId.value
    const person = witnessId.value
    const text = question.trim()
    if (id === null || person === null || text === '') return

    const thread = (chats[person] ??= [])
    thread.push({ from: 'player', text })
    thinking.value = true
    error.value = null
    try {
      const answer = await api.ask(id, person, text)
      thread.push({ from: 'witness', text: answer.reply, mood: answer.mood, degraded: answer.degraded })
      for (const fact of answer.revealedFacts) {
        if (!pinned.value.some((p) => p.id === fact.id)) pinned.value = [...pinned.value, { ...fact, personId: person }]
      }
    } catch (e) {
      thread.pop()
      fail(e)
    } finally {
      thinking.value = false
      persist()
    }
  }

  async function accuse(personId: string): Promise<void> {
    const id = caseId.value
    if (id === null) return
    const result = await guarded(() => api.accuse(id, personId))
    if (result) view.value = result
  }

  function leave(): void {
    stopWaiting()
    caseId.value = null
    view.value = null
    resetBranches()
    chats_reset()
    persist()
  }

  return {
    token,
    caseId,
    view,
    evidence,
    chats,
    pinned,
    selectedLocation,
    selectedHour,
    witnessId,
    branches,
    branchesLeft,
    branchEvidence,
    activeBranchId,
    activeBranch,
    currentEvidence,
    busy,
    thinking,
    error,
    caseFile,
    hours,
    isOpen,
    isClosed,
    start,
    resume,
    refresh,
    inspect,
    intervene,
    ask,
    accuse,
    leave,
  }
}

export type Game = ReturnType<typeof createGame>
