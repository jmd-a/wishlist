import { isSupportedLanguage, type Language } from './language'

const cookieName = 'locale'
const oneYearInSeconds = 31536000

export function readLanguageCookie(cookieHeader: string): Language | null {
  for (const entry of cookieHeader.split(';')) {
    const [name, value] = entry.trim().split('=')
    if (name === cookieName && value !== undefined && isSupportedLanguage(value)) {
      return value
    }
  }

  return null
}

export function writeLanguageCookie(target: { cookie: string }, language: Language): void {
  target.cookie = `${cookieName}=${language}; Path=/; Max-Age=${oneYearInSeconds}; SameSite=Lax`
}
