import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import './shared/i18n/i18n'
import { App } from './app/App'
import { followSystemTheme } from './shared/theme/systemTheme'

followSystemTheme(document.documentElement, window.matchMedia('(prefers-color-scheme: dark)'))

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
)
