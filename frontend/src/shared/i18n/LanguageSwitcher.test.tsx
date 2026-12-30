import { render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import i18n from './i18n'
import { LanguageSwitcher } from './LanguageSwitcher'

afterEach(() => {
  document.cookie = 'locale=; Path=/; Max-Age=0'
  vi.unstubAllGlobals()
})

describe('LanguageSwitcher', () => {
  it('showsCurrentLanguage', () => {
    render(<LanguageSwitcher />)

    expect(screen.getByRole('button').textContent).toBe('UA')
  })

  it('switchesUkrainianToEnglish', async () => {
    render(<LanguageSwitcher />)

    screen.getByRole('button').click()

    await vi.waitFor(() => expect(i18n.language).toBe('en'))
  })

  it('setsLanguageCookieOnSwitch', () => {
    render(<LanguageSwitcher />)

    screen.getByRole('button').click()

    expect(document.cookie).toContain('locale=en')
  })

  it('doesNotCallApiOnSwitch', () => {
    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)
    render(<LanguageSwitcher />)

    screen.getByRole('button').click()

    expect(fetchSpy).not.toHaveBeenCalled()
  })
})
