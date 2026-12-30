import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import en from '../../../locales/en.json'
import uk from '../../../locales/uk.json'
import { resolveLanguage } from './language'
import { readLanguageCookie } from './languageCookie'

i18n.on('languageChanged', (language) => {
  document.documentElement.lang = language
})

void i18n.use(initReactI18next).init({
  resources: { uk: { translation: uk }, en: { translation: en } },
  lng: readLanguageCookie(document.cookie) ?? resolveLanguage(navigator.languages),
  fallbackLng: 'en',
  interpolation: { escapeValue: false },
})

export default i18n
