import { act, fireEvent, render, screen } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AppModal } from './AppModal'

function renderModal(handlers: { onClose?: () => void; onConfirm?: () => void } = {}) {
  render(
    <AppModal
      show
      title="Бронювання"
      confirmLabel="Забронювати"
      onClose={handlers.onClose ?? vi.fn()}
      onConfirm={handlers.onConfirm ?? vi.fn()}
    >
      <p>Вміст</p>
    </AppModal>,
  )
}

describe('AppModal', () => {
  // The modal ends its transition on a timer that must not outlive the jsdom environment.
  beforeEach(() => {
    vi.useFakeTimers()
  })

  afterEach(() => {
    act(() => {
      vi.runAllTimers()
    })
    vi.useRealTimers()
  })

  it('rendersTitleAndConfirmButton', () => {
    renderModal()

    expect(screen.getByText('Бронювання')).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Забронювати' })).toBeTruthy()
  })

  it('closeButtonCallsOnClose', () => {
    const onClose = vi.fn()
    renderModal({ onClose })

    fireEvent.click(screen.getByRole('button', { name: 'Закрити' }))

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('confirmButtonCallsOnConfirm', () => {
    const onConfirm = vi.fn()
    renderModal({ onConfirm })

    fireEvent.click(screen.getByRole('button', { name: 'Забронювати' }))

    expect(onConfirm).toHaveBeenCalledOnce()
  })

  it('closeButtonHasTranslatedLabel', () => {
    renderModal()

    expect(screen.getByRole('button', { name: 'Закрити' }).getAttribute('aria-label')).toBe(
      'Закрити',
    )
  })
})
