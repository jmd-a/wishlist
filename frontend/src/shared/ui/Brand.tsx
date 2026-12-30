import { useTranslation } from 'react-i18next'
import logoUrl from './logo.svg'

export function Brand() {
  const { t } = useTranslation()

  return (
    <div className="brand">
      <img src={logoUrl} alt="" width={96} height={96} />
      {t('brand.name')}
    </div>
  )
}
