import { expect, it } from 'vitest'
import i18n from './i18n'

it('setsDocumentLanguageOnLanguageChange', async () => {
  await i18n.changeLanguage('en')

  expect(document.documentElement.lang).toBe('en')
})
