export type CaseStatus = 'preparing' | 'open' | 'solved' | 'failed'

export interface Location {
  id: string
  name: string
}

export interface Person {
  id: string
  name: string
}

export interface CaseFile {
  title: string
  start: string
  end: string
  locations: Location[]
  people: Person[]
  victimId: string
  crimeLocationId: string
  crimeTime: string
  trace: string | null
}

export interface CaseView {
  id: string
  status: CaseStatus
  inspectionsLeft: number
  accusedId: string | null
  caseFile: CaseFile | null
}

export interface Inspection {
  locationId: string
  hour: string
}

export interface Observation {
  time: string
  locationId: string
  personId: string
  activity: string | null
}

export interface Evidence {
  inspections: Inspection[]
  observations: Observation[]
}

export interface RevealedFact {
  id: string
  time: string
  locationId: string
  text: string
  summary: string
}

export interface Testimony {
  personId: string
  reply: string
  mood: string
  degraded: boolean
  revealedFacts: RevealedFact[]
}

export interface Subscription {
  hubUrl: string
  topic: string
  token: string
}

export interface Branch {
  id: string
  personId: string
  locationId: string
  time: string
  ready: boolean
}

export interface BranchesView {
  branches: Branch[]
  branchesLeft: number
}

export interface Intervention {
  personId: string
  locationId: string
  time: string
}
