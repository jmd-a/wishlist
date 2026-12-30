export type Language = 'uk' | 'en'

const supportedLanguages: readonly string[] = ['uk', 'en']

export function isSupportedLanguage(tag: string): tag is Language {
  return supportedLanguages.includes(tag)
}

export function resolveLanguage(browserLanguages: readonly string[]): Language {
  for (const browserLanguage of browserLanguages) {
    const primaryTag = browserLanguage.split('-')[0].toLowerCase()
    if (isSupportedLanguage(primaryTag)) {
      return primaryTag
    }
  }

  return 'en'
}
