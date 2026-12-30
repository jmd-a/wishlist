import { describe, expect, it } from 'vitest'
import { ApiError } from '../shared/api/ApiError'
import { shouldRetry } from './queryClient'

describe('shouldRetry', () => {
  it('doesNotRetryClientErrors', () => {
    expect(shouldRetry(0, new ApiError('unauthorized', 401))).toBe(false)
  })

  it('retriesNetworkErrors', () => {
    expect(shouldRetry(0, new ApiError('network_error', null))).toBe(true)
  })
})
