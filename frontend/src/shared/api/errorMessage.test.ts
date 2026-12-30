import { describe, expect, it } from 'vitest'
import { ApiError } from './ApiError'
import { errorMessageKey, violationMessageKey } from './errorMessage'

describe('errorMessageKey', () => {
  it('returnsKeyForApiErrorCode', () => {
    expect(errorMessageKey(new ApiError('forbidden', 403))).toBe('errors.forbidden')
  })

  it('returnsGenericKeyForNonApiError', () => {
    expect(errorMessageKey(new Error('boom'))).toBe('errors.unknown_error')
  })
})

describe('violationMessageKey', () => {
  it('returnsKeyForKnownViolationCode', () => {
    expect(violationMessageKey('not_blank')).toBe('violations.not_blank')
  })

  it('returnsInvalidKeyForUnknownViolationCode', () => {
    expect(violationMessageKey('something_new')).toBe('violations.invalid')
  })
})
