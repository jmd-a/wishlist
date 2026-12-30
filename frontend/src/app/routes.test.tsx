import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { routes } from './routes'

function renderAt(path: string) {
  render(
    <QueryClientProvider
      client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}
    >
      <RouterProvider router={createMemoryRouter(routes, { initialEntries: [path] })} />
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(Response.json({ username: 'olia' })))
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('routes', () => {
  it('showsLanguageSwitcherOnLoginPage', () => {
    renderAt('/login')

    expect(screen.getByRole('button', { name: 'Мова: українська. Перемкнути' })).toBeTruthy()
  })

  it('showsLanguageSwitcherOnRegisterPage', () => {
    renderAt('/register')

    expect(screen.getByRole('button', { name: 'Мова: українська. Перемкнути' })).toBeTruthy()
  })

  it('showsLanguageSwitcherOnNotFoundPage', () => {
    renderAt('/any-unknown-path')

    expect(screen.getByRole('button', { name: 'Мова: українська. Перемкнути' })).toBeTruthy()
  })

  it('showsNavigationOnProtectedPage', () => {
    renderAt('/search')

    expect(screen.getByRole('navigation', { name: 'Основне меню' })).toBeTruthy()
  })

  it('doesNotShowNavigationOnLoginPage', () => {
    renderAt('/login')

    expect(screen.queryByRole('navigation')).toBeNull()
  })

  it('rendersNotFoundPageForUnknownPath', () => {
    renderAt('/any-unknown-path')

    expect(screen.getByRole('heading', { name: '404' })).toBeTruthy()
    expect(screen.getByText('Сторінку не знайдено')).toBeTruthy()
  })

  it('notFoundPageLinksToHome', () => {
    renderAt('/any-unknown-path')

    expect(screen.getByRole('link', { name: 'На головну' }).getAttribute('href')).toBe('/')
  })

  it('rendersLoginPlaceholder', () => {
    renderAt('/login')

    expect(screen.getByRole('heading', { name: 'Вхід' })).toBeTruthy()
  })

  it('loginPageLinksToRegister', () => {
    renderAt('/login')

    expect(
      screen.getByRole('link', { name: 'Немає акаунта? Зареєструватись' }).getAttribute('href'),
    ).toBe('/register')
  })

  it('rendersRegisterPlaceholder', () => {
    renderAt('/register')

    expect(screen.getByRole('heading', { name: 'Реєстрація' })).toBeTruthy()
  })

  it('registerPageLinksToLogin', () => {
    renderAt('/register')

    expect(screen.getByRole('link', { name: 'Вже є акаунт? Увійти' }).getAttribute('href')).toBe(
      '/login',
    )
  })
})
