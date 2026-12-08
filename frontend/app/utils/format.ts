/** Display helpers. All dates/times are shown in the museum's timezone. */
const TZ = 'Asia/Kolkata'

const inr = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 })

export function formatInr(amount: number | null | undefined): string {
  return inr.format(amount ?? 0)
}

/** "2026-09-02" -> Date at local noon (avoids timezone day shifts). */
export function parseDay(day: string): Date {
  const [y, m, d] = day.split('-').map(Number)
  return new Date(Date.UTC(y!, m! - 1, d!, 12))
}

export function toDay(date: Date): string {
  return date.toISOString().slice(0, 10)
}

/** "Wednesday, 2 September 2026" */
export function formatLongDate(day: string): string {
  return parseDay(day).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' })
}

/** "2 Sept 2026" */
export function formatShortDate(day: string): string {
  return parseDay(day).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
}

/** { month: "SEPT", day: 5 } for the date badge. */
export function dateBadge(day: string): { month: string, day: number } {
  const d = parseDay(day)
  return { month: d.toLocaleDateString('en-GB', { month: 'short', timeZone: 'UTC' }).toUpperCase(), day: d.getUTCDate() }
}

/** "2 Sept, 10:32 pm" */
export function formatDateTime(iso: string | null | undefined): string {
  if (!iso) return '—'
  const d = new Date(iso)
  const date = d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: TZ })
  return `${date}, ${formatTime(iso)}`
}

/** "10:33:24 pm" (seconds) or "10:33 pm" */
export function formatTime(iso: string | null | undefined, seconds = false): string {
  if (!iso) return ''
  return new Date(iso).toLocaleTimeString('en-GB', { hour: 'numeric', minute: '2-digit', second: seconds ? '2-digit' : undefined, hour12: true, timeZone: TZ }).toLowerCase()
}

/** "3m ago" */
export function timeAgo(iso: string): string {
  const s = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000)
  if (s < 60) return 'just now'
  if (s < 3600) return `${Math.floor(s / 60)}m ago`
  if (s < 86400) return `${Math.floor(s / 3600)}h ago`
  return `${Math.floor(s / 86400)}d ago`
}

/** "09:30" -> "09:30"; used as-is in the design. */
export function formatHours(opens: string, closes: string): string {
  return `${opens} – ${closes}`
}

export const WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

export function weekdayName(iso: number | null | undefined): string | null {
  return iso ? WEEKDAYS[iso - 1] ?? null : null
}

export const CATEGORY_LABELS: Record<string, { label: string, ages: string }> = {
  adult: { label: 'Adult', ages: '18 – 59 years' },
  child: { label: 'Child', ages: '3 – 17 years' },
  senior: { label: 'Senior', ages: '60 years and above' },
}

export function categoryLabel(category: string): string {
  return CATEGORY_LABELS[category]?.label ?? category
}

export function nationalityLabel(nationality: string, short = false): string {
  if (short) return nationality === 'foreign' ? 'Non-Indian' : 'Indian'
  return nationality === 'foreign' ? 'Foreign national' : 'Indian national'
}
