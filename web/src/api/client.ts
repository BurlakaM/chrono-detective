import type { BranchesView, CaseView, Evidence, Intervention, Subscription, Testimony } from './types'

/** API error in the application/problem+json format. */
export class ApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

type Fetch = typeof fetch

const STATUS_MESSAGES: Record<number, string> = {
  401: 'You need to sign in again.',
  404: 'There is no such case or person.',
  409: 'Not possible now: the case is still being prepared or already closed.',
  422: 'Invalid request.',
  503: 'The service is temporarily unavailable, please try again.',
}

async function toError(response: Response): Promise<ApiError> {
  let detail: string | null = null
  try {
    const body: unknown = await response.json()
    if (typeof body === 'object' && body !== null && 'detail' in body && typeof body.detail === 'string') {
      detail = body.detail
    }
  } catch {
    // the body is not JSON: show a generic message
  }
  return new ApiError(detail ?? STATUS_MESSAGES[response.status] ?? `Error ${response.status}`, response.status)
}

export class GameApi {
  constructor(
    private readonly token: () => string | null,
    private readonly doFetch: Fetch = (...args) => fetch(...args),
  ) {}

  async registerPlayer(): Promise<string> {
    const body = await this.send<{ token: string }>('POST', '/api/v1/players')
    return body.token
  }

  requestCase(): Promise<CaseView> {
    return this.send('POST', '/api/v1/cases')
  }

  getCase(id: string): Promise<CaseView> {
    return this.send('GET', `/api/v1/cases/${id}`)
  }

  getEvidence(id: string): Promise<Evidence> {
    return this.send('GET', `/api/v1/cases/${id}/evidence`)
  }

  inspect(id: string, locationId: string, hour: string): Promise<Evidence> {
    return this.send('POST', `/api/v1/cases/${id}/inspections`, { locationId, hour })
  }

  branches(id: string): Promise<BranchesView> {
    return this.send('GET', `/api/v1/cases/${id}/branches`)
  }

  createBranch(id: string, intervention: Intervention): Promise<BranchesView> {
    return this.send('POST', `/api/v1/cases/${id}/branches`, intervention)
  }

  branchEvidence(id: string, branchId: string): Promise<Evidence> {
    return this.send('GET', `/api/v1/cases/${id}/branches/${branchId}/evidence`)
  }

  inspectInBranch(id: string, branchId: string, locationId: string, hour: string): Promise<Evidence> {
    return this.send('POST', `/api/v1/cases/${id}/branches/${branchId}/inspections`, { locationId, hour })
  }

  ask(id: string, personId: string, question: string): Promise<Testimony> {
    return this.send('POST', `/api/v1/cases/${id}/witnesses/${personId}/questions`, { question })
  }

  accuse(id: string, personId: string): Promise<CaseView> {
    return this.send('POST', `/api/v1/cases/${id}/accusation`, { personId })
  }

  subscription(id: string): Promise<Subscription> {
    return this.send('POST', `/api/v1/cases/${id}/subscription`)
  }

  private async send<T>(method: string, path: string, body?: unknown): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' }
    const token = this.token()
    if (token !== null) headers.Authorization = `Bearer ${token}`
    if (body !== undefined) headers['Content-Type'] = 'application/json'

    let response: Response
    try {
      response = await this.doFetch(path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) })
    } catch {
      throw new ApiError('Cannot reach the server.', 0)
    }
    if (!response.ok) throw await toError(response)
    return (await response.json()) as T
  }
}
