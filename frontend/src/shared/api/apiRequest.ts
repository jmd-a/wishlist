import { ApiError, type ErrorCode, type Violation, type ViolationCode } from './ApiError'

type RequestOptions = {
  readonly method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  readonly body?: unknown
}

const knownErrorCodes: readonly string[] = [
  'unauthorized',
  'forbidden',
  'not_found',
  'conflict',
  'validation_failed',
  'rate_limited',
]

const knownViolationCodes: readonly string[] = ['not_blank', 'invalid']

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null
}

function parseViolations(payload: Record<string, unknown>): Violation[] {
  if (!Array.isArray(payload.violations)) {
    return []
  }

  return payload.violations.filter(isRecord).map((violation) => ({
    field: String(violation.field),
    code: (knownViolationCodes.includes(String(violation.code))
      ? violation.code
      : 'invalid') as ViolationCode,
  }))
}

async function readJson(response: Response): Promise<unknown> {
  try {
    return await response.json()
  } catch {
    return null
  }
}

async function toApiError(response: Response): Promise<ApiError> {
  const payload = await readJson(response)
  if (!isRecord(payload) || !knownErrorCodes.includes(String(payload.code))) {
    return new ApiError('unknown_error', response.status)
  }

  const code = payload.code as ErrorCode

  return new ApiError(
    code,
    response.status,
    code === 'validation_failed' ? parseViolations(payload) : [],
  )
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  let response: Response
  try {
    response = await fetch(path, {
      method: options.method ?? 'GET',
      headers,
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
    })
  } catch {
    throw new ApiError('network_error', null)
  }

  if (!response.ok) {
    throw await toApiError(response)
  }

  if (response.status === 204) {
    return undefined as T
  }

  try {
    return (await response.json()) as T
  } catch {
    throw new ApiError('unknown_error', response.status)
  }
}
