type Theme = 'light' | 'dark'

type DarkSchemeQuery = {
  readonly matches: boolean
  addEventListener(type: 'change', listener: (event: { matches: boolean }) => void): void
}

function themeFor(prefersDark: boolean): Theme {
  return prefersDark ? 'dark' : 'light'
}

export function followSystemTheme(root: HTMLElement, darkSchemeQuery: DarkSchemeQuery): void {
  root.dataset.theme = themeFor(darkSchemeQuery.matches)
  darkSchemeQuery.addEventListener('change', (event) => {
    root.dataset.theme = themeFor(event.matches)
  })
}
