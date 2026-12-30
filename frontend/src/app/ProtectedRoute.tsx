import { Outlet } from 'react-router'
import { useUnauthorizedRedirect } from './useUnauthorizedRedirect'

export function ProtectedRoute() {
  useUnauthorizedRedirect()

  return <Outlet />
}
