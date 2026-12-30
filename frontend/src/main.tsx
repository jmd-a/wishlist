import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import './shared/i18n/i18n'
import { App } from './app/App'
import { applyTheme, readThemePreference, resolveTheme } from './shared/theme/theme'
import { ThemeProvider } from './shared/theme/ThemeProvider'

// Applied before the first render so a saved dark theme does not flash light.
const root = document.documentElement
applyTheme(
  root,
  resolveTheme(
    readThemePreference(localStorage),
    window.matchMedia('(prefers-color-scheme: dark)').matches,
  ),
)

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <ThemeProvider>
      <App />
    </ThemeProvider>
  </StrictMode>,
)
