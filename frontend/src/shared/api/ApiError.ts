export type ErrorCode =
  | 'unauthorized'
  | 'forbidden'
  | 'not_found'
  | 'conflict'
  | 'validation_failed'
  | 'rate_limited'
  | 'network_error'
  | 'unknown_error'

export type ViolationCode = 'not_blank' | 'invalid'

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
