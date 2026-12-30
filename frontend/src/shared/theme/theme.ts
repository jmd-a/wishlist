export type ThemePreference = 'system' | 'light' | 'dark'
export type Theme = 'light' | 'dark'

type ThemeStorage = {
  getItem(key: string): string | null
  setItem(key: string, value: string): void
}

type SchemeChange = { readonly matches: boolean }

type DarkSchemeQuery = {
  readonly matches: boolean
  addEventListener(type: 'change', listener: (event: SchemeChange) => void): void
  removeEventListener(type: 'change', listener: (event: SchemeChange) => void): void
}

const storageKey = 'theme'
const themePreferences: readonly string[] = ['system', 'light', 'dark']

function isThemePreference(value: string | null): value is ThemePreference {
  return value !== null && themePreferences.includes(value)
}

export function resolveTheme(preference: ThemePreference, prefersDark: boolean): Theme {
  if (preference === 'system') {
    return prefersDark ? 'dark' : 'light'
  }

  return preference
}

export function readThemePreference(storage: ThemeStorage): ThemePreference {
  try {
    const stored = storage.getItem(storageKey)
    return isThemePreference(stored) ? stored : 'system'
  } catch {
    return 'system'
  }
}

export function saveThemePreference(storage: ThemeStorage, preference: ThemePreference): void {
  try {
    storage.setItem(storageKey, preference)
  } catch {
    // Storage may be blocked (private mode); the choice then lasts only for this page view.
  }
}

// data-theme drives our tokens, data-bs-theme drives Bootstrap components.
export function applyTheme(root: HTMLElement, theme: Theme): void {
  root.dataset.theme = theme
  root.setAttribute('data-bs-theme', theme)
}

export function followThemePreference(
  root: HTMLElement,
  darkSchemeQuery: DarkSchemeQuery,
  preference: ThemePreference,
): () => void {
  applyTheme(root, resolveTheme(preference, darkSchemeQuery.matches))
  if (preference !== 'system') {
    return () => {}
  }

  const onChange = (event: SchemeChange) => {
    applyTheme(root, resolveTheme(preference, event.matches))
  }
  darkSchemeQuery.addEventListener('change', onChange)

  return () => darkSchemeQuery.removeEventListener('change', onChange)
}
