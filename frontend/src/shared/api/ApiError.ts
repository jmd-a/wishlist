// Codes the backend sends in its error responses.
export const serverErrorCodes = [
  'unauthorized',
  'forbidden',
  'not_found',
  'conflict',
  'validation_failed',
  'rate_limited',
] as const

// Client-side codes never arrive from the backend, so they are not parsed from responses.
export const errorCodes = [...serverErrorCodes, 'network_error', 'unknown_error'] as const

export const violationCodes = ['not_blank', 'invalid'] as const

export type ServerErrorCode = (typeof serverErrorCodes)[number]
export type ErrorCode = (typeof errorCodes)[number]
export type ViolationCode = (typeof violationCodes)[number]

export function isServerErrorCode(value: unknown): value is ServerErrorCode {
  return serverErrorCodes.some((code) => code === value)
}

export function isViolationCode(value: unknown): value is ViolationCode {
  return violationCodes.some((code) => code === value)
}

export type Violation = {
  readonly field: string
  readonly code: ViolationCode
}

export class ApiError extends Error {
  readonly code: ErrorCode
  readonly status: number | null
  readonly violations: readonly Violation[]

  constructor(code: ErrorCode, status: number | null, violations: readonly Violation[] = []) {
    super(code)
    this.name = 'ApiError'
    this.code = code
    this.status = status
    this.violations = violations
  }
}
