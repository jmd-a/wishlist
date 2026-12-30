import { useTranslation } from 'react-i18next'

export function WishlistsPage() {
  const { t } = useTranslation()

  return (
    <main className="page">
      <h1>{t('wishlists.title')}</h1>
    </main>
  )
}
