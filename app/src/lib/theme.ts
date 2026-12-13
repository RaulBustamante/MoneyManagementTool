export type Theme = 'system' | 'light' | 'dark'

const KEY = 'solvencia.theme'
/** --bg of each theme, for the status bar of the phone. */
const BACKGROUND = { light: '#ffffff', dark: '#060606' }

export function readTheme(): Theme {
  const saved = localStorage.getItem(KEY)
  return saved === 'light' || saved === 'dark' ? saved : 'system'
}

/** The phone decides unless the person chose one (DESIGN.md). */
export function applyTheme(theme: Theme): void {
  if (theme === 'system') {
    document.documentElement.removeAttribute('data-theme')
    localStorage.removeItem(KEY)
  } else {
    document.documentElement.setAttribute('data-theme', theme)
    localStorage.setItem(KEY, theme)
  }
  document.querySelectorAll<HTMLMetaElement>('meta[name="theme-color"]').forEach((meta) => {
    meta.content = BACKGROUND[theme === 'system' ? (meta.media.includes('dark') ? 'dark' : 'light') : theme]
  })
}
