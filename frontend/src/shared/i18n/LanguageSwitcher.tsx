import { useTranslation } from 'react-i18next'
import type { Language } from './language'
import { writeLanguageCookie } from './languageCookie'

export function LanguageSwitcher() {
  const { t, i18n } = useTranslation()

  const switchLanguage = () => {
    const next: Language = i18n.language === 'uk' ? 'en' : 'uk'
    void i18n.changeLanguage(next)
    writeLanguageCookie(document, next)
  }

  return (
    <button
      type="button"
      className="language-switcher"
      aria-label={t('languageSwitcher.label')}
      onClick={switchLanguage}
    >
      {t('languageSwitcher.short')}
    </button>
  )
}
