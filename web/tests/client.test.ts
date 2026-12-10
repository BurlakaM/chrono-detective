import { describe, expect, it, vi } from 'vitest'
import { ApiError, GameApi } from '../src/api/client'

const json = (body: unknown, status = 200): Response =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

describe('GameApi', () => {
  it('sends the bearer token and a JSON body', async () => {
    const doFetch = vi.fn<typeof fetch>().mockResolvedValue(json({ personId: 'olena' }))
    const api = new GameApi(() => 'secret', doFetch)

    await api.ask('case-1', 'olena', 'Where were you?')

    const [url, init] = doFetch.mock.calls[0] ?? []
    expect(url).toBe('/api/v1/cases/case-1/witnesses/olena/questions')
    expect(init?.method).toBe('POST')
    expect((init?.headers as Record<string, string>).Authorization).toBe('Bearer secret')
    expect(init?.body).toBe('{"question":"Where were you?"}')
  })

  it('does not send Authorization before the player exists', async () => {
    const doFetch = vi.fn<typeof fetch>().mockResolvedValue(json({ token: 't' }, 201))

    await new GameApi(() => null, doFetch).registerPlayer()

    expect((doFetch.mock.calls[0]?.[1]?.headers as Record<string, string>).Authorization).toBeUndefined()
  })

  it('turns problem+json into ApiError with the detail', async () => {
    const doFetch = vi.fn<typeof fetch>().mockResolvedValue(json({ detail: 'Case is closed.' }, 409))

    await expect(new GameApi(() => 't', doFetch).getCase('x')).rejects.toMatchObject({ status: 409, message: 'Case is closed.' })
  })

  it('falls back to a friendly message when there is no detail', async () => {
    const doFetch = vi.fn<typeof fetch>().mockResolvedValue(new Response('boom', { status: 503 }))

    await expect(new GameApi(() => 't', doFetch).getCase('x')).rejects.toBeInstanceOf(ApiError)
  })

  it('reports a network failure as status 0', async () => {
    const doFetch = vi.fn<typeof fetch>().mockRejectedValue(new TypeError('offline'))

    await expect(new GameApi(() => 't', doFetch).getCase('x')).rejects.toMatchObject({ status: 0 })
  })
})
