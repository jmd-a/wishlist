import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { NavLink } from 'react-router'
import { useCurrentUser } from '../features/identity/currentUser'
import logoUrl from '../shared/ui/logo.svg'

function Icon({ children }: { readonly children: ReactNode }) {
  return (
    <svg
      width="22"
      height="22"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      {children}
    </svg>
  )
}

function Item({ icon, label }: { readonly icon: ReactNode; readonly label: string }) {
  return (
    <>
      <span className="pill">{icon}</span>
      <span>{label}</span>
    </>
  )
}

export function Navigation() {
  const { t } = useTranslation()
  const { data: currentUser } = useCurrentUser()

  const homeIcon = (
    <Icon>
      <path d="M3 11l9-8 9 8" />
      <path d="M5 10v10h14V10" />
    </Icon>
  )
  const searchIcon = (
    <Icon>
      <circle cx="11" cy="11" r="7" />
      <path d="M20 20l-4-4" />
    </Icon>
  )
  const wishlistsIcon = (
    <Icon>
      <rect x="3" y="8" width="18" height="13" rx="2" />
      <path d="M12 8v13M3 13h18" />
      <path d="M12 8c-2-4-6-3-5 0M12 8c2-4 6-3 5 0" />
    </Icon>
  )
  const profileIcon = (
    <Icon>
      <circle cx="12" cy="8" r="4" />
      <path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
    </Icon>
  )

  return (
    <nav className="nav" aria-label={t('navigation.label')}>
      <div className="nav-logo">
        <img className="nav-logo-image" src={logoUrl} alt="" width={36} height={36} />
        {t('brand.name')}
      </div>
      <NavLink to="/" end>
        <Item icon={homeIcon} label={t('navigation.home')} />
      </NavLink>
      <NavLink to="/search">
        <Item icon={searchIcon} label={t('navigation.search')} />
      </NavLink>
      <NavLink to="/wishlists">
        <Item icon={wishlistsIcon} label={t('navigation.wishlists')} />
      </NavLink>
      {currentUser === undefined ? (
        // The profile link needs the username, which is still loading.
        <span className="nav-pending">
          <Item icon={profileIcon} label={t('navigation.profile')} />
        </span>
      ) : (
        <NavLink to={`/user/${encodeURIComponent(currentUser.username)}`}>
          <Item icon={profileIcon} label={t('navigation.profile')} />
        </NavLink>
      )}
    </nav>
  )
}
