/**
 * When the tabs in the CMS header do not fit in one row (for example a ModelAdmin with many models),
 * they are replaced by a dropdown that switches tabs. With enough room, the normal tabs come back.
 *
 * The dropdown only clicks the matching tab link, so everything the tab does (AJAX page load,
 * remembering the active tab, ...) works as before. The tab list is hidden, not removed, so we can
 * keep measuring whether it would fit.
 *
 * No flash of the full tab list: new tab bars are hidden by CSS until they are checked here, and
 * (see the observer below) they are checked before the browser paints.
 */
const CONTAINER = '.cms-content-header-tabs'
const NAV = 'ul.ui-tabs-nav'
const SELECT_CLASS = 'cmsn-tabs-select'
const DROPDOWN_CLASS = 'cmsn-tabs--dropdown'
// Until a tab bar has been checked, the CSS keeps its tabs hidden so the visitor never sees them jump to a dropdown.
const CHECKED_CLASS = 'cmsn-tabs--checked'
const ACTIVE_TAB = '.ui-tabs-active, .ui-state-active'
const LABEL = 'Choose a tab'
const DEBOUNCE_MS = 100

/** @param {HTMLElement} nav @returns {HTMLAnchorElement[]} the tab links, in order */
const getTabLinks = nav => [...nav.querySelectorAll(':scope > li > a')]

/**
 * True when the tabs wrap onto more than one row.
 * @param {HTMLElement} nav
 */
const wraps = nav => {
  const rows = new Set([...nav.children].map(li => Math.round(li.offsetTop)))
  return rows.size > 1
}

/**
 * Gets the dropdown in the container, creating it if needed.
 * @param {HTMLElement} container
 * @returns {HTMLSelectElement}
 */
const getSelect = container => {
  let select = container.querySelector(`:scope > select.${SELECT_CLASS}`)
  if (!select) {
    select = document.createElement('select')
    select.className = `form-select ${SELECT_CLASS}`
    select.setAttribute('aria-label', LABEL)
    container.append(select)
  }
  return select
}

/**
 * Makes the dropdown match the tabs (options and selected one) and turns the dropdown mode on or off.
 * Safe to run any number of times: it only changes the page when something differs.
 * @param {HTMLElement} container
 */
const update = container => {
  const nav = container.querySelector(NAV)
  if (!nav) return

  const links = getTabLinks(nav)
  const select = getSelect(container)

  const labels = links.map(link => link.textContent.replace(/\s+/g, ' ').trim())
  const signature = labels.join('|')
  if (select.dataset.signature !== signature) {
    select.replaceChildren(
      ...labels.map(label => {
        const option = document.createElement('option')
        option.textContent = label
        return option
      })
    )
    select.dataset.signature = signature
  }
  select.selectedIndex = links.findIndex(link => link.closest('li').matches(ACTIVE_TAB))

  // A hidden container (collapsed panel, other tab) cannot be measured: keep the current mode.
  if (nav.offsetParent !== null) {
    container.classList.toggle(DROPDOWN_CLASS, links.length > 1 && wraps(nav))
  }
  container.classList.add(CHECKED_CLASS)
}

const resizeObserver = new ResizeObserver(() => schedule())
let timer = null
let mutationObserver = null

const observeMutations = () =>
  mutationObserver.observe(document.body, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['class', 'aria-selected'],
  })

// A tab bar that is ready (jQuery UI has set it up) but not checked yet.
const UNCHECKED = `${CONTAINER}:not(.${CHECKED_CLASS}):has(${NAV})`

const run = () => {
  // Our own changes must not trigger another run.
  mutationObserver.disconnect()
  document.querySelectorAll(CONTAINER).forEach(container => {
    update(container)
    resizeObserver.observe(container) // no-op if already observed
  })
  observeMutations()
}

function schedule() {
  clearTimeout(timer)
  timer = setTimeout(run, DEBOUNCE_MS)
}

// Choosing an option clicks the matching tab link.
document.addEventListener('change', event => {
  const select = event.target.closest?.(`select.${SELECT_CLASS}`)
  if (!select) return
  const nav = select.closest(CONTAINER)?.querySelector(NAV)
  const link = nav ? getTabLinks(nav)[select.selectedIndex] : null
  if (link) link.click()
})

const start = () => {
  // Observer callbacks run before the browser paints. New tab bars are checked straight away
  // (no debounce), so they never show in the wrong state. Everything else can wait.
  mutationObserver = new MutationObserver(() => {
    if (document.querySelector(UNCHECKED)) {
      clearTimeout(timer)
      run()
    } else {
      schedule()
    }
  })
  observeMutations()
  window.addEventListener('resize', schedule)
  schedule()
}

if (document.body) {
  start()
} else {
  document.addEventListener('DOMContentLoaded', start)
}
