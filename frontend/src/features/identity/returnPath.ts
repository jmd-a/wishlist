const returnToParameter = 'returnTo'
const homePath = '/'

type RouterLocation = {
  readonly pathname: string
  readonly search: string
  readonly hash: string
}

export function buildLoginPath(location: RouterLocation): string {
  const originalPath = `${location.pathname}${location.search}${location.hash}`

  return `/login?${returnToParameter}=${encodeURIComponent(originalPath)}`
}

// Only same-origin paths are accepted, otherwise returnTo would be an open redirect.
function isSafeLocalPath(path: string): boolean {
  return path.startsWith('/') && !path.startsWith('//') && !path.startsWith('/\\')
}

export function resolveReturnPath(search: string): string {
  const returnTo = new URLSearchParams(search).get(returnToParameter)

  return returnTo !== null && isSafeLocalPath(returnTo) ? returnTo : homePath
}
