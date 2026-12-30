import { useCallback, useEffect, useMemo, useState } from 'react'
import type { ReactNode } from 'react'
import {
  followThemePreference,
  readThemePreference,
  saveThemePreference,
  type ThemePreference,
} from './theme'
import { ThemePreferenceContext } from './themePreferenceContext'

export function ThemeProvider({ children }: { readonly children: ReactNode }) {
  const [preference, setPreference] = useState(() => readThemePreference(localStorage))

  useEffect(
    () =>
      followThemePreference(
        document.documentElement,
        window.matchMedia('(prefers-color-scheme: dark)'),
        preference,
      ),
    [preference],
  )

  const changePreference = useCallback((next: ThemePreference) => {
    saveThemePreference(localStorage, next)
    setPreference(next)
  }, [])

  const value = useMemo(() => ({ preference, changePreference }), [preference, changePreference])

  return <ThemePreferenceContext value={value}>{children}</ThemePreferenceContext>
}
