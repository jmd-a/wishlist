import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { EmptyState } from './EmptyState'

describe('EmptyState', () => {
  it('showsEmptyMessage', () => {
    render(<EmptyState />)

    expect(screen.getByText('Тут поки нічого немає')).toBeTruthy()
  })

  it('rendersMainAction', () => {
    render(<EmptyState action={<button type="button">Створити</button>} />)

    expect(screen.getByRole('button', { name: 'Створити' })).toBeTruthy()
  })
})
