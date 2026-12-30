import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { LoadingState } from './LoadingState'

describe('LoadingState', () => {
  it('marksRegionBusy', () => {
    const { container } = render(<LoadingState />)

    expect(container.firstElementChild?.getAttribute('aria-busy')).toBe('true')
  })

  it('announcesLoadingText', () => {
    render(<LoadingState />)

    expect(screen.getByText('Завантаження…')).toBeTruthy()
  })
})
