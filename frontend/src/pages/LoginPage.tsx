import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Brand } from '../shared/ui/Brand'

export function LoginPage() {
  const { t } = useTranslation()

  return (
    <main className="page auth">
      <Brand />
      <h1>{t('login.title')}</h1>
      <Link to="/register">{t('login.toRegister')}</Link>
    </main>
  )
}
