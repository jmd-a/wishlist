import { describe, expect, it } from 'vitest'
import {
  applyTheme,
  followThemePreference,
  readThemePreference,
  resolveTheme,
  saveThemePreference,
  type ThemePreference,
} from './theme'

type ChangeListener = (event: { matches: boolean }) => void

function createDarkSchemeQuery(matches: boolean) {
  const listeners = new Set<ChangeListener>()
  return {
    matches,
    addEventListener: (_type: 'change', listener: ChangeListener) => {
      listeners.add(listener)
    },
    removeEventListener: (_type: 'change', listener: ChangeListener) => {
      listeners.delete(listener)
    },
    emitChange: (nextMatches: boolean) =>
      listeners.forEach((listener) => listener({ matches: nextMatches })),
  }
}

function createStorage(initial: Record<string, string> = {}) {
  const values = new Map(Object.entries(initial))
  return {
    getItem: (key: string) => values.get(key) ?? null,
    setItem: (key: string, value: string) => {
      values.set(key, value)
    },
  }
}

const throwingStorage = {
  getItem: (): string | null => {
    throw new Error('blocked')
  },
  setItem: (): void => {
    throw new Error('blocked')
  },
}

function follow(preference: ThemePreference, systemIsDark: boolean) {
  const root = document.createElement('html')
  const query = createDarkSchemeQuery(systemIsDark)
  const unsubscribe = followThemePreference(root, query, preference)
  return { root, query, unsubscribe }
}

describe('resolveTheme', () => {
  it('explicitPreferenceIgnoresSystem', () => {
    expect(resolveTheme('light', true)).toBe('light')
  })
})

describe('followThemePreference', () => {
  it('setsDarkThemeWhenSystemPrefersDark', () => {
    const { root } = follow('system', true)

    expect(root.dataset.theme).toBe('dark')
  })

  it('setsLightThemeWhenSystemPrefersLight', () => {
    const { root } = follow('system', false)

    expect(root.dataset.theme).toBe('light')
  })

  it('switchesThemeWhenSystemPreferenceChanges', () => {
    const { root, query } = follow('system', false)

    query.emitChange(true)

    expect(root.dataset.theme).toBe('dark')
  })

  it('explicitPreferenceIgnoresSystemChange', () => {
    const { root, query } = follow('light', false)

    query.emitChange(true)

    expect(root.dataset.theme).toBe('light')
  })

  it('stopsFollowingAfterUnsubscribe', () => {
    const { root, query, unsubscribe } = follow('system', false)
    unsubscribe()

    query.emitChange(true)

    expect(root.dataset.theme).toBe('light')
  })
})

describe('applyTheme', () => {
  it('appliesThemeToBothThemeAttributes', () => {
    const root = document.createElement('html')

    applyTheme(root, 'dark')

    expect([root.dataset.theme, root.getAttribute('data-bs-theme')]).toEqual(['dark', 'dark'])
  })
})

describe('themePreferenceStorage', () => {
  it('readsSystemWhenNothingStored', () => {
    expect(readThemePreference(createStorage())).toBe('system')
  })

  it('readsStoredPreference', () => {
    expect(readThemePreference(createStorage({ theme: 'dark' }))).toBe('dark')
  })

  it('readsSystemForUnknownStoredValue', () => {
    expect(readThemePreference(createStorage({ theme: 'sepia' }))).toBe('system')
  })

  it('readsSystemWhenStorageThrows', () => {
    expect(readThemePreference(throwingStorage)).toBe('system')
  })

  it('savesPreference', () => {
    const storage = createStorage()

    saveThemePreference(storage, 'dark')

    expect(storage.getItem('theme')).toBe('dark')
  })

  it('ignoresStorageFailureOnSave', () => {
    expect(() => saveThemePreference(throwingStorage, 'dark')).not.toThrow()
  })
})
