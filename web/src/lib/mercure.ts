import type { Subscription } from '../api/types'
import { SseParser } from './sse'

/**
 * Слухає хаб Mercure через fetch: EventSource не вміє заголовок Authorization,
 * а хаб 1.x приймає токен лише в заголовку чи cookie.
 * Повертає функцію, що зупиняє підписку.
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
      // обрив чи зупинка: клієнт має запасне опитування
    }
  })()

  return () => controller.abort()
}
