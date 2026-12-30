import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Brand } from '../shared/ui/Brand'

export function RegisterPage() {
  const { t } = useTranslation()

  return (
    <main className="page auth">
      <Brand />
      <h1>{t('register.title')}</h1>
      <Link to="/login">{t('register.toLogin')}</Link>
    </main>
  )
}
