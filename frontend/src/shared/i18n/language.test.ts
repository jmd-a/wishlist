import { describe, expect, it } from 'vitest'
import { resolveLanguage } from './language'

describe('resolveLanguage', () => {
  it('returnsUkrainianForUkrainianBrowser', () => {
    expect(resolveLanguage(['uk-UA'])).toBe('uk')
  })

  it('returnsEnglishForEnglishBrowser', () => {
    expect(resolveLanguage(['en-US'])).toBe('en')
  })

  it('fallsBackToEnglishForUnsupportedLanguage', () => {
    expect(resolveLanguage(['de-DE'])).toBe('en')
  })

  it('picksFirstSupportedLanguageInPreferenceOrder', () => {
    expect(resolveLanguage(['de-DE', 'uk-UA', 'en'])).toBe('uk')
  })

  it('fallsBackToEnglishWithoutBrowserLanguages', () => {
    expect(resolveLanguage([])).toBe('en')
  })
})
