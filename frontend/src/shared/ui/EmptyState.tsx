import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'

export function EmptyState({ action }: { readonly action?: ReactNode }) {
  const { t } = useTranslation()

  return (
    <div className="state-block center">
      <p>{t('states.empty')}</p>
      {action}
    </div>
  )
}
