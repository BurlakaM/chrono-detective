import type { Subscription } from '../api/types'
import { SseParser } from './sse'

/**
 * Listens to the Mercure hub with fetch: EventSource cannot send an Authorization header,
 * and a 1.x hub accepts the token only in a header or a cookie.
 * Returns a function that stops the subscription.
 */
export function listen(
  subscription: Subscription,
  onData: (data: string) => void,
  doFetch: typeof fetch = (...args) => fetch(...args),
): () => void {
  const controller = new AbortController()

  void (async () => {
    const url = `${subscription.hubUrl}?${new URLSearchParams({ match: subscription.topic })}`
    try {
      const response = await doFetch(url, {
        headers: { Authorization: `Bearer ${subscription.token}`, Accept: 'text/event-stream' },
        signal: controller.signal,
      })
      if (!response.ok || response.body === null) return

      const parser = new SseParser()
      const reader = response.body.pipeThrough(new TextDecoderStream()).getReader()
      for (;;) {
        const { done, value } = await reader.read()
        if (done) return
        for (const event of parser.push(value)) onData(event.data)
      }
    } catch {
      // dropped or stopped: the client falls back to polling
    }
  })()

  return () => controller.abort()
}
