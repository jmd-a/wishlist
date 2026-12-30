import { useLocation } from 'react-router'
import { resolveReturnPath } from './returnPath'

export function useReturnPath(): string {
  return resolveReturnPath(useLocation().search)
}
