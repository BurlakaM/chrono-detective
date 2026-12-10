/** Hours that can be inspected: from the start of the day to its end, one hour apart (HH:00). */
export function hoursBetween(start: string, end: string): string[] {
  const from = Number.parseInt(start.slice(0, 2), 10)
  const to = Number.parseInt(end.slice(0, 2), 10)
  const hours: string[] = []
  for (let h = from; h < to; h++) hours.push(`${String(h).padStart(2, '0')}:00`)
  return hours
}

/** The hour a time belongs to: "19:30" -> "19:00". */
export function hourOf(time: string): string {
  return `${time.slice(0, 2)}:00`
}
