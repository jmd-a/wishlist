import { useTranslation } from 'react-i18next'

export function LoadingState() {
  const { t } = useTranslation()

  return (
    <div className="state-block" aria-busy="true">
      <span className="visually-hidden">{t('states.loading')}</span>
      <div className="skeleton" />
      <div className="skeleton" />
      <div className="skeleton short" />
    </div>
  )
}
