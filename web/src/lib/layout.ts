export interface Point {
  x: number
  y: number
}

/** Розташування відомих локацій на карті міста (в одиницях viewBox 600×380). */
const KNOWN: Record<string, Point> = {
  square: { x: 300, y: 190 },
  workshop: { x: 470, y: 90 },
  pharmacy: { x: 130, y: 90 },
  tavern: { x: 470, y: 290 },
  library: { x: 130, y: 290 },
  houses: { x: 300, y: 60 },
}

/** Відомі локації стоять на своїх місцях, невідомі розкладаються по колу. */
export function layoutLocations(ids: string[]): Record<string, Point> {
  const result: Record<string, Point> = {}
  const unknown = ids.filter((id) => !(id in KNOWN))
  for (const id of ids) {
    const known = KNOWN[id]
    if (known) result[id] = known
  }
  unknown.forEach((id, i) => {
    const angle = (2 * Math.PI * i) / Math.max(unknown.length, 1)
    result[id] = { x: 300 + 220 * Math.cos(angle), y: 190 + 140 * Math.sin(angle) }
  })
  return result
}
