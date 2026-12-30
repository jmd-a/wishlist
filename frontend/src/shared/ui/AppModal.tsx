import type { ReactNode } from 'react'
import Modal from 'react-bootstrap/Modal'
import { useTranslation } from 'react-i18next'
import { ConfirmButton } from './ConfirmButton'

type AppModalProps = {
  readonly show: boolean
  readonly title: string
  readonly confirmLabel: string
  readonly onClose: () => void
  readonly onConfirm: () => void
  readonly confirmDisabled?: boolean
  readonly children: ReactNode
}

export function AppModal({
  show,
  title,
  confirmLabel,
  onClose,
  onConfirm,
  confirmDisabled = false,
  children,
}: AppModalProps) {
  const { t } = useTranslation()

  return (
    // A click on the backdrop must not close the dialog: typed input would be lost.
    <Modal show={show} onHide={onClose} dialogClassName="app-modal" backdrop="static">
      <Modal.Header closeButton closeLabel={t('modal.close')}>
        <Modal.Title>{title}</Modal.Title>
      </Modal.Header>
      <Modal.Body>{children}</Modal.Body>
      <Modal.Footer>
        <ConfirmButton onClick={onConfirm} disabled={confirmDisabled}>
          {confirmLabel}
        </ConfirmButton>
      </Modal.Footer>
    </Modal>
  )
}
