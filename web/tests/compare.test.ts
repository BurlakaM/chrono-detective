import { describe, expect, it } from 'vitest'
import type { Evidence, Observation } from '../src/api/types'
import { compareTimelines } from '../src/lib/compare'

const seen = (locationId: string, hour: string, observations: Observation[] = []): Evidence => ({
  inspections: [{ locationId, hour }],
  observations,
})
const at = (time: string, personId: string, locationId = 'workshop', activity: string | null = null): Observation => ({ time, personId, locationId, activity })

describe('compareTimelines', () => {
  it('hides places that look the same in both histories', () => {
    const same = seen('library', '19:00', [at('19:00', 'olena', 'library')])

    expect(compareTimelines(same, same)).toEqual([])
  })

  it('shows what disappeared from the main history and what appeared in the branch', () => {
    const main = seen('workshop', '21:00', [])
    const branch = seen('workshop', '21:00', [at('21:15', 'matvii')])

    const [difference] = compareTimelines(main, branch)

    expect(difference).toMatchObject({ locationId: 'workshop', hour: '21:00', missing: null, onlyMain: [], onlyBranch: [at('21:15', 'matvii')] })
  })

  it('does not compare an hour that only one history has inspected', () => {
    const main = seen('tavern', '20:00', [at('20:00', 'taras', 'tavern')])
    const branch: Evidence = { inspections: [], observations: [] }

    expect(compareTimelines(main, branch)).toEqual([
      { locationId: 'tavern', hour: '20:00', missing: 'branch', onlyMain: [], onlyBranch: [], same: [] },
    ])
  })
})
