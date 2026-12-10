import type { Evidence, Observation } from '../api/types'
import { hourOf } from './time'

export interface Difference {
  locationId: string
  hour: string
  /** In which timeline this hour has not been inspected yet: nothing to compare with. */
  missing: 'main' | 'branch' | null
  onlyMain: Observation[]
  onlyBranch: Observation[]
  same: Observation[]
}

const keyOf = (o: Observation): string => `${o.time}|${o.personId}|${o.locationId}|${o.activity ?? ''}`
const slot = (locationId: string, hour: string): string => `${locationId}|${hour}`

function within(evidence: Evidence, locationId: string, hour: string): Observation[] {
  return evidence.observations.filter((o) => o.locationId === locationId && hourOf(o.time) === hour)
}

/**
 * Compares two timelines where the player has looked. Returns only what differs:
 * a difference in observations, or an hour inspected in one timeline only.
 */
export function compareTimelines(main: Evidence, branch: Evidence): Difference[] {
  const seenMain = new Set(main.inspections.map((i) => slot(i.locationId, i.hour)))
  const seenBranch = new Set(branch.inspections.map((i) => slot(i.locationId, i.hour)))
  const inspections = [...main.inspections, ...branch.inspections].filter(
    (item, index, all) => all.findIndex((other) => slot(other.locationId, other.hour) === slot(item.locationId, item.hour)) === index,
  )

  const result: Difference[] = []
  for (const { locationId, hour } of inspections) {
    const key = slot(locationId, hour)
    const missing = !seenMain.has(key) ? 'main' : !seenBranch.has(key) ? 'branch' : null
    const a = within(main, locationId, hour)
    const b = within(branch, locationId, hour)
    const inBranch = new Set(b.map(keyOf))
    const inMain = new Set(a.map(keyOf))
    const onlyMain = missing === null ? a.filter((o) => !inBranch.has(keyOf(o))) : []
    const onlyBranch = missing === null ? b.filter((o) => !inMain.has(keyOf(o))) : []
    if (missing === null && onlyMain.length === 0 && onlyBranch.length === 0) continue
    result.push({ locationId, hour, missing, onlyMain, onlyBranch, same: missing === null ? a.filter((o) => inBranch.has(keyOf(o))) : [] })
  }
  return result.sort((x, y) => x.hour.localeCompare(y.hour) || x.locationId.localeCompare(y.locationId))
}
