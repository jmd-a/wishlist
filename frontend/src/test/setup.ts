import { cleanup } from '@testing-library/react'
import { afterEach, beforeEach } from 'vitest'
import i18n from '../shared/i18n/i18n'

// jsdom reports en-US, so the language is pinned to keep tests deterministic.
beforeEach(async () => {
  await i18n.changeLanguage('uk')
})

afterEach(cleanup)
