/**
 * Shapes returned by the Laravel API (/api/v1).
 * One interface per Laravel API Resource (backend/app/Http/Resources).
 */

/** Error body produced by bootstrap/app.php for every failed request. */
export interface ApiErrorBody {
  message: string
  code: string
  errors?: Record<string, string[]>
  [extra: string]: unknown
}

export interface DataResponse<T> {
  data: T
}

export interface Paginated<T> {
  data: T[]
  links: Record<string, string | null>
  meta: { current_page: number, last_page: number, per_page: number, total: number, from: number | null, to: number | null }
}

/** GET /health */
export interface HealthStatus {
  status: 'ok' | 'degraded'
  database: 'ok' | 'unavailable'
  time: string
}

/** Built-in venues are garden, library, submarine and lightshow; super admins can add more. */
export type VenueSlug = string
export type Category = 'adult' | 'child' | 'senior'
export type Nationality = 'indian' | 'foreign'
export type EntryRule = 'always_open' | 'single' | 'rooms'
export type BookingStatus = 'confirmed' | 'completed' | 'expired' | 'cancelled'
export type TicketStatus = 'active' | 'partly_used' | 'fully_used' | 'cancelled' | 'expired'
export type EntitlementState = 'pending' | 'inside' | 'completed'
export type StaffRole = 'scanner' | 'admin' | 'superadmin'

export type VenueTheme = 'slate' | 'gold' | 'teal' | 'violet' | 'rose' | 'blue' | 'green'

export interface Venue {
  slug: VenueSlug
  name: string
  short_name: string
  icon: string
  theme: VenueTheme
  sort_order: number
  daily_capacity?: number | null
  prices?: PriceTable
  subtitle: string
  description: string
  duration_minutes: number | null
  entry_rule: EntryRule
  is_included: boolean
  is_bookable: boolean
  highlights: string[]
  rooms: { number: number, name: string }[]
  from_price_inr: Record<Nationality, number | null>
}

export type PriceTable = Record<Nationality, Record<Category, number>>

export interface Tariff {
  updated_at: string | null
  updated_by?: { name: string } | null
  rule_count: number
  venues: { slug: VenueSlug, name: string, is_included: boolean, prices: PriceTable }[]
}

export interface PublicSettings {
  museum_name: string
  support_email: string
  support_phone: string
  address: string
  directions: string
  opens_at: string
  closes_at: string
  closing_weekday: number | null
  advance_days: number
  max_visitors: number
  same_day_cutoff: string
}

export interface Country { id: number, name: string, iso2: string, dial_code: string | null }
export interface StateOption { id: number, name: string }

export interface Visitor {
  mobile: string
  name: string | null
  first_name: string | null
  initials: string
  email: string | null
  country?: Country | null
  state?: StateOption | null
  city_name: string | null
  default_nationality: Nationality
}

export interface OtpSent { mobile: string, expires_in: number, resend_in: number, dev_code?: string }
export interface OtpVerified { token: string, visitor: Visitor, is_new: boolean }

export interface BookingConfig {
  today: string
  min_date: string
  max_date: string
  closing_weekday: number | null
  same_day_open: boolean
  same_day_cutoff: string
  max_visitors: number
  venues: { slug: VenueSlug, name: string, is_bookable: boolean, sold_out_dates: string[] }[]
}

export interface QuoteLine {
  venue: VenueSlug
  venue_name: string
  category: Category
  nationality: Nationality
  unit_price_inr: number
  qty: number
  total_inr: number
}

export interface Quote {
  lines: QuoteLine[]
  per_visitor_inr: number[]
  garden_total_inr: number
  venues_total_inr: number
  total_inr: number
}

export interface Entitlement {
  venue: { slug: VenueSlug, name: string }
  entry_rule: EntryRule
  state: EntitlementState
  entered_at: string | null
  exited_at: string | null
  rooms_completed?: number
  rooms_total?: number
  rooms?: { number: number, state: 'done' | 'inside' | 'open' }[]
}

export interface Ticket {
  code: string
  code_display: string
  short_ref: string
  booking_reference?: string
  holder_name: string
  category: Category
  nationality: Nationality
  visit_date: string
  status: TicketStatus
  entitlements: Entitlement[]
}

export interface TicketDetail extends Ticket {
  history: { direction: 'entry' | 'exit', venue: VenueSlug, room: number | null, label: string, at: string }[]
  availability: { venue: VenueSlug, name: string, label: string, done: boolean }[]
}

export interface BookingSummary {
  reference: string
  visit_date: string
  status: BookingStatus
  venues: { slug: VenueSlug, name: string }[]
  guests: number
  holders: { name: string, code_suffix: string }[]
  total_inr: number
  created_at: string
  can_cancel?: boolean
  visitor?: { name: string, email: string, mobile: string }
}

export interface Booking extends BookingSummary {
  contact: { name: string, email: string, mobile: string, city_name: string, state: string | null, country: string }
  lines: QuoteLine[]
  garden_total_inr: number
  venues_total_inr: number
  tickets: Ticket[]
  payment: { reference: string, provider: string, status: string, paid_at: string | null } | null
  deliveries: { channel: 'email' | 'sms', status: string, sent_at: string | null }[]
}

export interface WalletResponse {
  data: BookingSummary[]
  meta: { counts: { upcoming: number, history: number, live_tickets: number } }
}

export interface StaffUser {
  id: number
  name: string
  email: string
  initials: string
  role: StaffRole
  is_active: boolean
  venues: VenueSlug[]
  gate_id: number | null
  gate: { code: string, name: string } | null
  last_login_at: string | null
  is_self: boolean
}

export interface StaffProfile extends StaffUser {
  scan_venues: { slug: VenueSlug, name: string, entry_rule: EntryRule, rooms: number[] }[]
}

export interface StaffLogin { token: string, user: StaffUser, home: string }

export interface ScanDecision {
  result: 'allowed' | 'denied'
  direction: 'entry' | 'exit'
  reason: string | null
  title: string
  message: string
  hint: string | null
  scanned_at: string
  code_display: string
  venue: VenueSlug
  ticket: {
    holder_name: string
    category: Category
    nationality: Nationality
    short_ref: string
    this_venue: Entitlement | null
    access: { venue: VenueSlug, name: string, state: EntitlementState, rooms_completed: number | null, rooms_total: number | null }[]
  } | null
}

export interface ScanEvent {
  id: number
  result: 'allowed' | 'denied'
  direction: 'entry' | 'exit'
  holder_name: string | null
  code_display: string
  venue: { slug: VenueSlug, name: string }
  room: number | null
  message: string
  reason: string | null
  reason_label: string | null
  scanned_by: { name: string | null, gate_code: string | null }
  created_at: string
}

export interface AdminOverview {
  date: string
  kpis: {
    bookings_today: number
    tickets_today: number
    revenue_today_inr: number
    revenue_all_time_inr: number
    scans_today: number
    inside_now: number
    upcoming_bookings: number
  }
  revenue_14d: { date: string, total_inr: number }[]
  gate_activity_14d: { date: string, allowed: number, denied: number }[]
  visitor_mix: { adult: number, child: number, senior: number, indian: number, foreign: number }
  venue_demand: { venue: VenueSlug, name: string, bookings: number }[]
  ticket_states: Record<TicketStatus, number>
  latest_bookings: BookingSummary[]
  latest_scans: ScanEvent[]
}

export interface TicketSummary {
  code: string
  code_display: string
  short_ref: string
  holder_name: string
  category: Category
  nationality: Nationality
  visit_date: string
  venues: VenueSlug[]
  library: { visited: number, total: number } | null
  status: TicketStatus
}

export interface AdminVisitor {
  id: number
  name: string
  initials: string
  email: string | null
  mobile: string
  from: string | null
  rate: Nationality
  bookings_count: number
  lifetime_value_inr: number
  joined_at: string
}

export interface Faq { id: number, question: string, answer: string, sort_order?: number, is_published?: boolean }

export interface Gate { id: number, code: string, name: string, users_count?: number, scan_events_count?: number }

export interface AdminSettings {
  identity: { museum_name: string, support_email: string, support_phone: string, address: string, directions: string }
  hours: { opens_at: string, closes_at: string, closing_weekday: number | null }
  rules: { advance_days: number, max_visitors: number, same_day_cutoff: string }
  venues: { slug: VenueSlug, name: string, is_bookable: boolean, daily_capacity: number | null }[]
}
