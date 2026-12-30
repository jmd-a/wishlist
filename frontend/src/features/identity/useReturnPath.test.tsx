import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { expect, it } from 'vitest'
import { useReturnPath } from './useReturnPath'

function ReturnPathProbe() {
  return <p data-testid="return-path">{useReturnPath()}</p>
}

it('providesReturnPathOnLoginPage', () => {
  const router = createMemoryRouter([{ path: '/login', element: <ReturnPathProbe /> }], {
    initialEntries: ['/login?returnTo=%2Fwishlists'],
  })

  render(<RouterProvider router={router} />)

  expect(screen.getByTestId('return-path').textContent).toBe('/wishlists')
})
