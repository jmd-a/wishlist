import { Outlet } from 'react-router'
import { LanguageSwitcher } from '../shared/i18n/LanguageSwitcher'

export function RootLayout() {
  return (
    <>
      <div className="floating-actions">
        <LanguageSwitcher />
      </div>
      <Outlet />
    </>
  )
}
