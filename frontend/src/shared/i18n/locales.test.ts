import { expect, it } from 'vitest'
import en from '../../../locales/en.json'
import uk from '../../../locales/uk.json'

function collectKeys(node: object, prefix = ''): string[] {
  return Object.entries(node)
    .flatMap(([key, value]) =>
      typeof value === 'object' ? collectKeys(value, `${prefix}${key}.`) : [`${prefix}${key}`],
    )
    .sort()
}

it('englishHasSameKeysAsUkrainian', () => {
  expect(collectKeys(en)).toEqual(collectKeys(uk))
})
