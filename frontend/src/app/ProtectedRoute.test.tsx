import { QueryClient, QueryClientProvider, useMutation, useQuery } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import { useEffect, type ReactNode } from 'react'
import { createMemoryRouter, RouterProvider, useLocation, type RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { ApiError, type ErrorCode } from '../shared/api/ApiError'
import { ProtectedRoute } from './ProtectedRoute'

function FailingQuery({ code }: { code: ErrorCode }) {
  useQuery({
    queryKey: ['failing', code],
    queryFn: () => Promise.reject(new ApiError(code, 401)),
    retry: false,
  })

  return <p>protected content</p>
}

function FailingMutation() {
  const { mutate } = useMutation({
    mutationFn: () => Promise.reject(new ApiError('unauthorized', 401)),
  })
  useEffect(() => mutate(), [mutate])

  return <p>protected content</p>
}

function CurrentLocation() {
  const location = useLocation()

  return <p data-testid="location">{`${location.pathname}${location.search}`}</p>
}

function renderAt(path: string, protectedElement: ReactNode) {
  const routes: RouteObject[] = [
    { element: <ProtectedRoute />, children: [{ path: '/wishlists', element: protectedElement }] },
    { path: '/login', element: <CurrentLocation /> },
  ]
  const router = createMemoryRouter(routes, { initialEntries: [path] })
  const queryClient = new QueryClient()

  render(
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )

  return queryClient
}

function waitForFailedQuery(queryClient: QueryClient) {
  return waitFor(() => expect(queryClient.getQueryCache().getAll()[0]?.state.status).toBe('error'))
}

describe('ProtectedRoute', () => {
  it('redirectsToLoginWithReturnPathOnUnauthorizedQuery', async () => {
    renderAt('/wishlists?page=2', <FailingQuery code="unauthorized" />)

    const location = await screen.findByTestId('location')

    expect(location.textContent).toBe('/login?returnTo=%2Fwishlists%3Fpage%3D2')
  })

  it('redirectsToLoginOnUnauthorizedMutation', async () => {
    renderAt('/wishlists', <FailingMutation />)

    const location = await screen.findByTestId('location')

    expect(location.textContent).toBe('/login?returnTo=%2Fwishlists')
  })

  it('doesNotRedirectOnOtherApiErrors', async () => {
    const queryClient = renderAt('/wishlists', <FailingQuery code="rate_limited" />)

    await waitForFailedQuery(queryClient)

    expect(screen.queryByTestId('location')).toBeNull()
  })

  it('doesNotRedirectOnUnauthorizedOutsideProtectedRoute', async () => {
    const router = createMemoryRouter(
      [
        {
          path: '/login',
          element: (
            <>
              <FailingQuery code="unauthorized" />
              <CurrentLocation />
            </>
          ),
        },
      ],
      { initialEntries: ['/login'] },
    )
    const queryClient = new QueryClient()
    render(
      <QueryClientProvider client={queryClient}>
        <RouterProvider router={router} />
      </QueryClientProvider>,
    )

    await waitForFailedQuery(queryClient)

    expect(screen.getByTestId('location').textContent).toBe('/login')
  })
})
