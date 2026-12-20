/**
 * Remembers the active CMS tab (in the URL hash and for 10 minutes in localStorage)
 * and re-applies it after load, back/forward navigation and AJAX content swaps.
 */
import { saveTabToStorage } from './storage'
import { applySavedTab } from './apply-saved-tab'

// --- Event Listeners ---

// 1. Initial Page Load
window.addEventListener('load', () => setTimeout(applySavedTab, 500))

// 2. Browser Back/Forward Navigation (History API)
window.addEventListener('popstate', () => setTimeout(applySavedTab, 100))

// 3. AJAX Content Swaps (MutationObserver)
// This watches the DOM for injected elements and tries to apply the tab logic
const observer = new MutationObserver(() => {
  // We use a tiny timeout to let Silverstripe finish rendering the UI tabs
  setTimeout(applySavedTab, 100)
})

// Watch the body for changes. (Can be optimized by replacing document.body with the specific wrapper element)
observer.observe(document.body, { childList: true, subtree: true })

// 4. Click Listener (Event Delegation)
document.addEventListener('click', event => {
  const anchor = event.target.closest('a.ui-tabs-anchor')

  if (anchor) {
    const href = anchor.getAttribute('href')
    if (href && href.includes('#')) {
      const hash = href.substring(href.indexOf('#'))

      saveTabToStorage(hash)
      const newUrl = window.location.pathname + window.location.search + hash
      history.replaceState(null, '', newUrl)
    }
  }
})
