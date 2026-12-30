import { useTranslation } from 'react-i18next'

export function SearchPage() {
  const { t } = useTranslation()

  return (
    <main className="page">
      <h1>{t('search.title')}</h1>
    </main>
  )
}
