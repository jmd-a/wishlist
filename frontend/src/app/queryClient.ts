import { QueryClient } from '@tanstack/react-query'
import { ApiError } from '../shared/api/ApiError'

const maxRetries = 3

// Client errors are final: retrying would only delay the 401 redirect.
export function shouldRetry(failureCount: number, error: Error): boolean {
  const isClientError =
    error instanceof ApiError && error.status !== null && error.status >= 400 && error.status < 500

  return !isClientError && failureCount < maxRetries
}

export function createQueryClient(): QueryClient {
  return new QueryClient({ defaultOptions: { queries: { retry: shouldRetry } } })
}
