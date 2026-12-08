/**
 * Runtime theme helper for non-Tailwind consumers (SVG charts, JsBarcode, etc.).
 * Reads CSS custom properties from :root on the client with SSR-safe fallbacks.
 */
export const THEME_FALLBACKS = {
  primary: '#845f42',
  primaryHover: '#6b4c34',
  primaryLight: '#9a7a5f',
  secondary950: '#172047',
  secondary800: '#273471',
  surface: '#ffffff',
  surfaceAlt: '#f5f2ec',
  line: '#e6e0d8',
  muted: '#69727d',
} as const

export function getThemeVar(cssVar: string, fallback: string): string {
  if (typeof window === 'undefined') return fallback
  const value = getComputedStyle(document.documentElement).getPropertyValue(cssVar).trim()
  return value || fallback
}
