import { describe, expect, it } from 'vitest'
import { readLanguageCookie, writeLanguageCookie } from './languageCookie'

describe('languageCookie', () => {
  it('readsLanguageFromCookie', () => {
    expect(readLanguageCookie('theme=dark; locale=en; other=1')).toBe('en')
  })

  it('returnsNullWithoutLanguageCookie', () => {
    expect(readLanguageCookie('theme=dark')).toBeNull()
  })

  it('returnsNullForUnsupportedCookieValue', () => {
    expect(readLanguageCookie('locale=de')).toBeNull()
  })

  it('writesLanguageCookieForOneYearOnRootPath', () => {
    const target = { cookie: '' }

    writeLanguageCookie(target, 'uk')

    expect(target.cookie).toBe('locale=uk; Path=/; Max-Age=31536000; SameSite=Lax')
  })
})
