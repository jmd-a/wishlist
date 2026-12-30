import { useTranslation } from 'react-i18next'
import { errorMessageKey } from '../api/errorMessage'
import { ConfirmButton } from './ConfirmButton'

type ErrorStateProps = {
  readonly error: unknown
  readonly onRetry: () => void
}

export function ErrorState({ error, onRetry }: ErrorStateProps) {
  const { t } = useTranslation()

  return (
    <div className="state-block center" role="alert">
      <p>{t('states.errorTitle')}</p>
      <p className="muted">{t(errorMessageKey(error))}</p>
      <ConfirmButton onClick={onRetry}>{t('states.retry')}</ConfirmButton>
    </div>
  )
}
