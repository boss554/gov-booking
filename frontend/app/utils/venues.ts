import type { VenueTheme } from '~/types/api'

/**
 * Venue colour themes the super admin can pick (Admin → Venues).
 * Class names are written out in full so Tailwind can find them.
 */
export const VENUE_THEMES: Record<VenueTheme, { label: string, hex: string, header: string, chip: string, solid: string, soft: string }> = {
  slate: { label: 'Slate', hex: '#2a3350', header: 'bg-linear-to-br from-[#2e3858] to-[#1a2139]', chip: 'bg-slate-100 text-slate-600 ring-slate-200', solid: 'bg-garden', soft: 'bg-slate-100 text-slate-600' },
  gold: { label: 'Gold', hex: '#b98a38', header: 'bg-linear-to-br from-[#bb8d3c] to-[#8b6322]', chip: 'bg-amber-50 text-amber-800 ring-amber-200', solid: 'bg-library', soft: 'bg-amber-50 text-amber-700' },
  teal: { label: 'Teal', hex: '#1f8a78', header: 'bg-linear-to-br from-[#27a088] to-[#156b5b]', chip: 'bg-teal-50 text-teal-800 ring-teal-200', solid: 'bg-submarine', soft: 'bg-teal-50 text-teal-700' },
  violet: { label: 'Violet', hex: '#6a3fc4', header: 'bg-linear-to-br from-[#7d54dc] to-[#5530a8]', chip: 'bg-violet-50 text-violet-800 ring-violet-200', solid: 'bg-lightshow', soft: 'bg-violet-50 text-violet-700' },
  rose: { label: 'Rose', hex: '#b83a5e', header: 'bg-linear-to-br from-[#c94a6e] to-[#8f2748]', chip: 'bg-rose-50 text-rose-800 ring-rose-200', solid: 'bg-rose-600', soft: 'bg-rose-50 text-rose-700' },
  blue: { label: 'Blue', hex: '#2f64b3', header: 'bg-linear-to-br from-[#3b74c7] to-[#1f4b8f]', chip: 'bg-blue-50 text-blue-800 ring-blue-200', solid: 'bg-blue-600', soft: 'bg-blue-50 text-blue-700' },
  green: { label: 'Green', hex: '#2f8a4a', header: 'bg-linear-to-br from-[#3a9d58] to-[#216b37]', chip: 'bg-green-50 text-green-800 ring-green-200', solid: 'bg-green-600', soft: 'bg-green-50 text-green-700' },
}

/** Icons the super admin can pick (Lucide names; must match Venue::ICONS in Laravel). */
export const VENUE_ICONS = ['map-pin', 'book-open', 'anchor', 'sparkles', 'landmark', 'ship', 'compass', 'palette', 'camera', 'music', 'trees', 'ticket']

/** Fallback look for the four built-in venues before the catalogue has loaded. */
const BUILT_IN: Record<string, { icon: string, theme: VenueTheme, short: string }> = {
  garden: { icon: 'map-pin', theme: 'slate', short: 'Garden' },
  library: { icon: 'book-open', theme: 'gold', short: 'Library' },
  submarine: { icon: 'anchor', theme: 'teal', short: 'Submarine' },
  lightshow: { icon: 'sparkles', theme: 'violet', short: 'Light show' },
}

/** Icon, colours and short label for a venue, from the venue catalogue (managed in the admin). */
export function venueStyle(slug: string) {
  const venue = useVenueCatalog().bySlug(slug)
  const fallback = BUILT_IN[slug]
  const theme = VENUE_THEMES[venue?.theme ?? fallback?.theme ?? 'slate']
  return {
    ...theme,
    icon: `lucide:${venue?.icon ?? fallback?.icon ?? 'ticket'}`,
    short: venue?.short_name || fallback?.short || slug,
  }
}
