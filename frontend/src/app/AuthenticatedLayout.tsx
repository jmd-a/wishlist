import { Outlet } from 'react-router'
import { Navigation } from './Navigation'

export function AuthenticatedLayout() {
  return (
    <div className="with-navigation">
      <Navigation />
      <Outlet />
    </div>
  )
}
