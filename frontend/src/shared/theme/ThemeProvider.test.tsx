import { act, render, screen } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ThemeProvider } from './ThemeProvider'
import { useThemePreference } from './themePreferenceContext'

function Probe() {
  const { preference, changePreference } = useThemePreference()
  return (
    <button type="button" onClick={() => changePreference('dark')}>
      {preference}
    </button>
  )
}

function renderProbe() {
  render(
    <ThemeProvider>
      <Probe />
    </ThemeProvider>,
  )
}

beforeEach(() => {
  localStorage.clear()
  vi.stubGlobal(
    'matchMedia',
    vi.fn().mockReturnValue({
      matches: false,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }),
  )
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('ThemeProvider', () => {
  it('defaultsToSystemPreference', () => {
    renderProbe()

    expect(screen.getByRole('button').textContent).toBe('system')
  })

  it('changePreferenceStoresItInLocalStorage', () => {
    renderProbe()

    act(() => screen.getByRole('button').click())

    expect(localStorage.getItem('theme')).toBe('dark')
  })

  it('changePreferenceAppliesTheme', () => {
    renderProbe()

    act(() => screen.getByRole('button').click())

    expect(document.documentElement.dataset.theme).toBe('dark')
  })

  it('changePreferenceDoesNotCallApi', () => {
    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)
    renderProbe()

    act(() => screen.getByRole('button').click())

    expect(fetchSpy).not.toHaveBeenCalled()
  })
})
