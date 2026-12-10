/** A Server-Sent Events event. */
export interface SseEvent {
  id: string | null
  data: string
}

/** Parses an SSE stream in chunks: a chunk may end in the middle of a line. */
export class SseParser {
  private buffer = ''
  private data: string[] = []
  private id: string | null = null

  push(chunk: string): SseEvent[] {
    this.buffer += chunk
    const events: SseEvent[] = []
    let newline: number
    while ((newline = this.buffer.search(/\r\n|\n|\r/)) !== -1) {
      const match = /^(\r\n|\n|\r)/.exec(this.buffer.slice(newline))
      const length = match?.[0].length ?? 1
      const line = this.buffer.slice(0, newline)
      this.buffer = this.buffer.slice(newline + length)

      if (line === '') {
        if (this.data.length > 0) events.push({ id: this.id, data: this.data.join('\n') })
        this.data = []
      } else if (line.startsWith('data:')) {
        this.data.push(line.slice(5).replace(/^ /, ''))
      } else if (line.startsWith('id:')) {
        this.id = line.slice(3).replace(/^ /, '')
      }
      // comments (lines starting with ":") and other fields are ignored
    }
    return events
  }
}
