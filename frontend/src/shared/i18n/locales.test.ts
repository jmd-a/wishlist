import { describe, expect, it } from 'vitest'
import en from '../../../locales/en.json'
import uk from '../../../locales/uk.json'
import { errorCodes, violationCodes } from '../api/ApiError'

function collectKeys(node: object, prefix = ''): string[] {
  return Object.entries(node)
    .flatMap(([key, value]) =>
      typeof value === 'object' ? collectKeys(value, `${prefix}${key}.`) : [`${prefix}${key}`],
    )
    .sort()
}

describe('locales', () => {
  it('englishHasSameKeysAsUkrainian', () => {
    expect(collectKeys(en)).toEqual(collectKeys(uk))
  })

  it('everyErrorCodeHasTranslation', () => {
    const translatedCodes = Object.keys(uk.errors).sort()

    expect(translatedCodes).toEqual([...errorCodes].sort())
  })

  it('everyViolationCodeHasTranslation', () => {
    const translatedCodes = Object.keys(uk.violations).sort()

    expect(translatedCodes).toEqual([...violationCodes].sort())
  })
})
