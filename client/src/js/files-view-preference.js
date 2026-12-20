/**
 * Remembers the Files section view (thumbnails / list) in a cookie.
 *
 * The asset admin only reads the view from the URL (?view=table), so:
 *  - whenever the URL contains ?view=..., we store it in a cookie;
 *  - whenever the Files section is opened without a view, we redirect to the
 *    stored one (or DEFAULT_VIEW if the user has never chosen).
 */
const COOKIE_NAME = 'cms_assets_view'
const COOKIE_MAX_AGE = 10 * 365 * 24 * 60 * 60 // ~10 years
const DEFAULT_VIEW = 'table' // 'table' = list, 'tile' = thumbnails
const VIEWS = ['tile', 'table']
const PATH_REGEX = /\/admin\/assets(\/|$)/

const readCookie = () => {
  const match = document.cookie.match(
    new RegExp(`(?:^|; )${COOKIE_NAME}=([^;]*)`)
  )
  return match ? decodeURIComponent(match[1]) : null
}

const writeCookie = view => {
  const secure = window.location.protocol === 'https:' ? '; Secure' : ''
  document.cookie = `${COOKIE_NAME}=${encodeURIComponent(
    view
  )}; path=/; max-age=${COOKIE_MAX_AGE}; SameSite=Lax${secure}`
}

const sync = () => {
  if (window.self !== window.top) return
  if (!PATH_REGEX.test(window.location.pathname)) return

  const url = new URL(window.location.href)
  const current = url.searchParams.get('view')

  if (current) {
    if (VIEWS.includes(current) && readCookie() !== current) {
      writeCookie(current)
    }
    return
  }

  const stored = readCookie()
  const preferred = VIEWS.includes(stored) ? stored : DEFAULT_VIEW
  // thumbnails is what the asset admin shows when no view is given
  if (preferred === 'tile') return

  url.searchParams.set('view', preferred)
  window.location.replace(url.toString())
}

const wrapHistoryMethod = name => {
  const original = window.history[name]
  window.history[name] = function (...args) {
    const result = original.apply(this, args)
    sync()
    return result
  }
}

wrapHistoryMethod('pushState')
wrapHistoryMethod('replaceState')
window.addEventListener('popstate', sync)
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', sync)
} else {
  sync()
}
