import { getTabFromStorage } from './storage'

// --- Core Tab Application Logic ---

const runClick = el => {
  // Intelligently find the 'a' and 'li' regardless of which one 'el' is
  const ahref = el.tagName.toLowerCase() === 'a' ? el : el.querySelector('a')
  const liNode = el.tagName.toLowerCase() === 'li' ? el : el.closest('li')

  const clickEvent = new Event('click', { bubbles: true })

  // Trigger click and add class to the anchor
  if (ahref) {
    ahref.dispatchEvent(clickEvent)
    ahref.classList.add('active')
  }

  // If 'el' is the li, dispatch the click on it as well (preserving your original logic)
  if (el !== ahref) {
    el.dispatchEvent(clickEvent)
  }

  // Add the active class to the list item
  if (liNode) {
    liNode.classList.add('ui-state-active')
  }
}

// Clicks the parent tab first (for nested tabs), then the tab itself
const findClicker = selector => {
  const initialElement = document.querySelector(`[aria-controls="${selector}"]`)
  if (initialElement) {
    const tabPanel = initialElement.parentElement.closest('.ui-tabs-panel')
    if (tabPanel && tabPanel.id) {
      findClicker(tabPanel.id)
    }
    runClick(initialElement)
  }
}

// We export this so it can be run on Initial Load, Back Button, AND Ajax Swaps
export const applySavedTab = () => {
  const activeHash = window.location.hash || getTabFromStorage()

  if (activeHash) {
    const inputString = activeHash.replace('#', '')
    const targetElement = document.querySelector(
      `[aria-controls="${inputString}"]`
    )

    // Bail if tab doesn't exist yet, or if we've already applied it (prevents infinite loops)
    if (!targetElement || targetElement.dataset.tabApplied === 'true') return

    const parts = inputString.split(/_(?=[A-Z])/)
    const lastPart = parts.pop()
    const ariaControlsValue = parts.length
      ? `${parts.join('_')}_${lastPart}`
      : lastPart

    findClicker(ariaControlsValue)

    // Mark as applied so the MutationObserver doesn't trigger this continuously
    targetElement.dataset.tabApplied = 'true'

    // Update URL correctly
    if (!window.location.hash) {
      const newUrl =
        window.location.pathname + window.location.search + activeHash
      history.replaceState(null, '', newUrl)
    }
  }
}
