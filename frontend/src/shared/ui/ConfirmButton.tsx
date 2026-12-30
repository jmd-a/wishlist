import type { ReactNode } from 'react'
import Button from 'react-bootstrap/Button'

type ConfirmButtonProps = {
  readonly children: ReactNode
  readonly onClick?: () => void
  readonly disabled?: boolean
  readonly type?: 'button' | 'submit'
}

export function ConfirmButton({
  children,
  onClick,
  disabled = false,
  type = 'button',
}: ConfirmButtonProps) {
  return (
    <Button variant="primary" className="w-100" type={type} disabled={disabled} onClick={onClick}>
      {children}
    </Button>
  )
}
