import { createContext, useContext } from 'react'
import type { ThemePreference } from './theme'

export type ThemePreferenceContextValue = {
  readonly preference: ThemePreference
  readonly changePreference: (preference: ThemePreference) => void
}

export const ThemePreferenceContext = createContext<ThemePreferenceContextValue | null>(null)

export function useThemePreference(): ThemePreferenceContextValue {
  const value = useContext(ThemePreferenceContext)
  if (value === null) {
    throw new Error('useThemePreference must be used inside ThemeProvider')
  }

  return value
}
