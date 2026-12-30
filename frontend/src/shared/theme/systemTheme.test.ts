import { describe, expect, it } from 'vitest'
import { followSystemTheme } from './systemTheme'

type ChangeListener = (event: { matches: boolean }) => void

function createDarkSchemeQuery(matches: boolean) {
  const listeners: ChangeListener[] = []
  return {
    matches,
    addEventListener: (_type: 'change', listener: ChangeListener) => {
      listeners.push(listener)
    },
    emitChange: (nextMatches: boolean) =>
      listeners.forEach((listener) => listener({ matches: nextMatches })),
  }
}

describe('followSystemTheme', () => {
  it('setsDarkThemeWhenSystemPrefersDark', () => {
    const root = document.createElement('html')

    followSystemTheme(root, createDarkSchemeQuery(true))

    expect(root.dataset.theme).toBe('dark')
  })

  it('setsLightThemeWhenSystemPrefersLight', () => {
    const root = document.createElement('html')

    followSystemTheme(root, createDarkSchemeQuery(false))

    expect(root.dataset.theme).toBe('light')
  })

  it('switchesThemeWhenSystemPreferenceChanges', () => {
    const root = document.createElement('html')
    const query = createDarkSchemeQuery(false)
    followSystemTheme(root, query)

    query.emitChange(true)

    expect(root.dataset.theme).toBe('dark')
  })
})
