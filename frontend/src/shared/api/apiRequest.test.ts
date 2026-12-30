import { afterEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from './ApiError'
import { apiRequest } from './apiRequest'

function stubFetch(response: Response) {
  const fetchMock = vi.fn().mockResolvedValue(response)
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

async function captureError(request: Promise<unknown>): Promise<ApiError> {
  try {
    await request
  } catch (error) {
    return error as ApiError
  }
  throw new Error('Request did not fail')
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('apiRequest', () => {
  it('returnsParsedJsonOnSuccess', async () => {
    stubFetch(Response.json({ username: 'olia' }))

    const result = await apiRequest<{ username: string }>('/api/me')

    expect(result).toEqual({ username: 'olia' })
  })

  it('returnsUndefinedOnNoContent', async () => {
    stubFetch(new Response(null, { status: 204 }))

    const result = await apiRequest<void>('/api/session', { method: 'DELETE' })

    expect(result).toBeUndefined()
  })

  it('sendsBodyAsJson', async () => {
    const fetchMock = stubFetch(Response.json({}))

    await apiRequest('/api/session', { method: 'POST', body: { username: 'olia' } })

    const [, init] = fetchMock.mock.calls[0]
    expect(init.body).toBe('{"username":"olia"}')
    expect(init.headers['Content-Type']).toBe('application/json')
  })

  it('throwsErrorWithCodeFromErrorResponse', async () => {
    stubFetch(Response.json({ code: 'unauthorized' }, { status: 401 }))

    const error = await captureError(apiRequest('/api/me'))

    expect(error).toBeInstanceOf(ApiError)
    expect(error.code).toBe('unauthorized')
    expect(error.status).toBe(401)
  })

  it('throwsValidationErrorWithViolations', async () => {
    const body = {
      code: 'validation_failed',
      violations: [{ field: 'email', code: 'not_blank' }],
    }
    stubFetch(Response.json(body, { status: 422 }))

    const error = await captureError(apiRequest('/api/users', { method: 'POST', body: {} }))

    expect(error.code).toBe('validation_failed')
    expect(error.violations).toEqual([{ field: 'email', code: 'not_blank' }])
  })

  it('mapsUnknownViolationCodeToInvalid', async () => {
    const body = {
      code: 'validation_failed',
      violations: [{ field: 'email', code: 'something_new' }],
    }
    stubFetch(Response.json(body, { status: 422 }))

    const error = await captureError(apiRequest('/api/users', { method: 'POST', body: {} }))

    expect(error.violations).toEqual([{ field: 'email', code: 'invalid' }])
  })

  it('doesNotAcceptClientSideCodeFromServer', async () => {
    stubFetch(Response.json({ code: 'network_error' }, { status: 500 }))

    const error = await captureError(apiRequest('/api/me'))

    expect(error.code).toBe('unknown_error')
    expect(error.status).toBe(500)
  })

  it('throwsUnknownErrorOnNonJsonResponse', async () => {
    stubFetch(new Response('<html>Internal Server Error</html>', { status: 500 }))

    const error = await captureError(apiRequest('/api/me'))

    expect(error.code).toBe('unknown_error')
    expect(error.status).toBe(500)
  })

  it('throwsUnknownErrorOnNonJsonSuccessResponse', async () => {
    stubFetch(new Response('<html>OK</html>', { status: 200 }))

    const error = await captureError(apiRequest('/api/me'))

    expect(error).toBeInstanceOf(ApiError)
    expect(error.code).toBe('unknown_error')
    expect(error.status).toBe(200)
  })

  it('throwsUnknownErrorOnUnrecognizedCode', async () => {
    stubFetch(Response.json({ code: 'something_new' }, { status: 400 }))

    const error = await captureError(apiRequest('/api/me'))

    expect(error.code).toBe('unknown_error')
  })

  it('throwsNetworkErrorWhenFetchRejects', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    const error = await captureError(apiRequest('/api/me'))

    expect(error.code).toBe('network_error')
    expect(error.status).toBeNull()
  })
})
