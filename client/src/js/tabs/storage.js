// --- Configuration & Storage Helpers ---
const EXPIRY_MS = 10 * 60 * 1000 // 10 minutes

// Generates a unique key based on the current URL path
const getStorageKey = () => `active_ui_tab_${window.location.pathname}`

export const saveTabToStorage = hash => {
  const key = getStorageKey()
  localStorage.setItem(
    key,
    JSON.stringify({ hash, expiry: Date.now() + EXPIRY_MS })
  )
}

export const getTabFromStorage = () => {
  const key = getStorageKey()
  try {
    const storedData = localStorage.getItem(key)
    if (!storedData) return null

    const { hash, expiry } = JSON.parse(storedData)
    if (Date.now() > expiry) {
      localStorage.removeItem(key)
      return null
    }
    return hash
  } catch (e) {
    return null
  }
}
