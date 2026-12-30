import { ApiError, isViolationCode, type ErrorCode, type ViolationCode } from './ApiError'

export function errorMessageKey(error: unknown): `errors.${ErrorCode}` {
  return error instanceof ApiError ? `errors.${error.code}` : 'errors.unknown_error'
}

export function violationMessageKey(code: string): `violations.${ViolationCode}` {
  return isViolationCode(code) ? `violations.${code}` : 'violations.invalid'
}
