import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'

export function NotFoundPage() {
  const { t } = useTranslation()

  return (
    <main className="page narrow">
      <div className="card center">
        <h1>{t('notFound.code')}</h1>
        <p>{t('notFound.title')}</p>
        <p className="muted">{t('notFound.message')}</p>
        <Link className="button block" to="/">
          {t('notFound.toHome')}
        </Link>
      </div>
    </main>
  )
}
