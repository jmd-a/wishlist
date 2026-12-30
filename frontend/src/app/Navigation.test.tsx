import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Navigation } from './Navigation'

function renderNavigation(path = '/') {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(Response.json({ username: 'olia' })))
  render(
    <QueryClientProvider
      client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}
    >
      <MemoryRouter initialEntries={[path]}>
        <Navigation />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('Navigation', () => {
  it('showsFourMenuItems', () => {
    renderNavigation()

    expect(screen.getByText('Головна')).toBeTruthy()
    expect(screen.getByText('Пошук')).toBeTruthy()
    expect(screen.getByText('Вішлісти')).toBeTruthy()
    expect(screen.getByText('Профіль')).toBeTruthy()
  })

  it('linksProfileToCurrentUser', async () => {
    renderNavigation()

    const profileLink = await screen.findByRole('link', { name: 'Профіль' })

    expect(profileLink.getAttribute('href')).toBe('/user/olia')
  })

  it('marksCurrentPage', () => {
    renderNavigation('/search')

    expect(screen.getByRole('link', { name: 'Пошук' }).getAttribute('aria-current')).toBe('page')
  })

  it('showsLogoInNavigation', () => {
    renderNavigation()

    expect(screen.getByRole('navigation').querySelector('img.nav-logo-image')).not.toBeNull()
  })
})
