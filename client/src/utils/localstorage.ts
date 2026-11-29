const ACCESS_TOKEN_KEY = 'token'
const REFRESH_TOKEN_KEY = 'refreshToken'

function writeStorage(write: () => void): void {
  try {
    write()
  } catch (error) {
    console.warn('Local storage is unavailable', error)
  }
}

export function getTokenFromLocalStorage(): string | null {
  try {
    return localStorage.getItem(ACCESS_TOKEN_KEY)
  } catch {
    return null
  }
}

export function setTokenToLocalStorage(token: string): void {
  writeStorage(() => localStorage.setItem(ACCESS_TOKEN_KEY, token))
}

export function getRefreshTokenFromLocalStorage(): string | null {
  try {
    return localStorage.getItem(REFRESH_TOKEN_KEY)
  } catch {
    return null
  }
}

export function setRefreshTokenToLocalStorage(token: string): void {
  writeStorage(() => localStorage.setItem(REFRESH_TOKEN_KEY, token))
}

export function removeTokenFromLocalStorage(): void {
  writeStorage(() => {
    localStorage.removeItem(ACCESS_TOKEN_KEY)
    localStorage.removeItem(REFRESH_TOKEN_KEY)
  })
}
