import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { describe, expect, it } from 'vitest'
import { routes } from './routes'

function renderAt(path: string) {
  render(<RouterProvider router={createMemoryRouter(routes, { initialEntries: [path] })} />)
}

describe('routes', () => {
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
