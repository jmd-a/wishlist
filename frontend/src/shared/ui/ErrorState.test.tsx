import { fireEvent, render, screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { ApiError } from '../api/ApiError'
import { ErrorState } from './ErrorState'

describe('ErrorState', () => {
  it('showsMessageForErrorCode', () => {
    render(<ErrorState error={new ApiError('rate_limited', 429)} onRetry={vi.fn()} />)

    expect(screen.getByText('Забагато спроб. Спробуйте трохи пізніше.')).toBeTruthy()
  })

  it('showsGenericMessageForUnknownError', () => {
    render(<ErrorState error={new Error('boom')} onRetry={vi.fn()} />)

    expect(screen.getByText('Щось пішло не так.')).toBeTruthy()
  })

  it('retryButtonCallsOnRetry', () => {
    const onRetry = vi.fn()
    render(<ErrorState error={new ApiError('network_error', null)} onRetry={onRetry} />)

    fireEvent.click(screen.getByRole('button', { name: 'Спробувати ще' }))

    expect(onRetry).toHaveBeenCalledOnce()
  })
})
