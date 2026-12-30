import { useQuery } from '@tanstack/react-query'
import { apiRequest } from '../../shared/api/apiRequest'

export type CurrentUser = {
  readonly username: string
}

export function fetchCurrentUser(): Promise<CurrentUser> {
  return apiRequest<CurrentUser>('/api/auth/me')
}

export function useCurrentUser() {
  return useQuery({ queryKey: ['currentUser'], queryFn: fetchCurrentUser })
}
