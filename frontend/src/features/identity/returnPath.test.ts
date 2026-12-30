import { describe, expect, it } from 'vitest'
import { buildLoginPath, resolveReturnPath } from './returnPath'

describe('returnPath', () => {
  it('buildsLoginPathWithCurrentPathAsReturnTo', () => {
    const location = { pathname: '/wishlists', search: '?page=2', hash: '' }

    expect(buildLoginPath(location)).toBe('/login?returnTo=%2Fwishlists%3Fpage%3D2')
  })

  it('resolvesReturnPathFromReturnToParameter', () => {
    expect(resolveReturnPath('?returnTo=%2Fwishlists%3Fpage%3D2')).toBe('/wishlists?page=2')
  })

  it('fallsBackToHomeWithoutReturnToParameter', () => {
    expect(resolveReturnPath('')).toBe('/')
  })

  it('rejectsProtocolRelativeReturnTo', () => {
    expect(resolveReturnPath('?returnTo=%2F%2Fevil.example')).toBe('/')
  })

  it('rejectsAbsoluteUrlReturnTo', () => {
    expect(resolveReturnPath('?returnTo=https%3A%2F%2Fevil.example')).toBe('/')
  })
})
