# Booking System — Video Analysis

2026-09-19

The video shows a ticketing platform for a fictional **Maritime Heritage Museum**. It has three apps on one backend: a public site where visitors book, a gate scanner console, and a super admin back office.

## Source and method

- **File:** `WhatsApp Video 2026-09-19 at 11.57.00 AM.mp4`, 7 min 42 s, 1024×576, 30 fps, desktop only.
- **Sampling:** 220 frames, taken at every scene change and at least every 3 s. Key screens were then checked at full resolution.
- **Structure of the recording:** a dark title card opens each part (Module 1 public site and booking, Module 2 gate scanner, Module 3 super admin, Epilogue). A dark caption bar along the bottom labels 79 numbered tests (for example *TEST 07 Wrong verification code*, *EXPECTED: DENIED*).
- **Not part of the product:** the title cards and the bottom test caption bar belong to the recording. We will **not** build them.
- **Data shown in the video:** the visit date is Wednesday, 2 September 2026. Currency is INR (₹). The location is Mumbai, India.
- **Confidence:** text and layout are readable at full resolution. Exact pixel sizes, hex colours and font names are estimates and are marked as such.

## Global UI analysis (items 1–26)

### 1. Page and screen list

| # | Screen | Area | Seen at |
| --- | --- | --- | --- |
| 1 | Home (landing) | Public | 0:01 |
| 2 | What to see | Public | 0:21 |
| 3 | Tickets & prices | Public | 0:28 |
| 4 | Plan your visit | Public | 0:34 |
| 5 | Visitor sign-in (mobile number) | Visitor auth | 0:40 |
| 6 | Visitor OTP entry | Visitor auth | 0:46 |
| 7 | Book your visit, step 1: Date & places | Visitor | 0:50 |
| 8 | Book your visit, step 2: Visitors | Visitor | 1:07 |
| 9 | Book your visit, step 3: Your details | Visitor | 1:27 |
| 10 | Book your visit, step 4: Review & pay | Visitor | 1:43 |
| 11 | Booking confirmation ("You're all set") | Visitor | 1:52 |
| 12 | My tickets (Upcoming, Live tickets, History tabs) | Visitor | 2:00 |
| 13 | Ticket detail (entry history) | Visitor | 2:13 |
| 14 | Staff sign-in | Staff auth | 2:37 |
| 15 | Gate scanner console | Scanner | 2:45 |
| 16 | Admin Overview (dashboard) | Admin | 5:19 |
| 17 | Admin Bookings + booking detail modal | Admin | 5:32 |
| 18 | Admin Tickets | Admin | 5:51 |
| 19 | Admin Scan log | Admin | 5:54 |
| 20 | Admin Visitors | Admin | 6:08 |
| 21 | Admin Pricing | Admin | 6:13 |
| 22 | Admin Staff + add/remove modals | Admin | 6:31 |
| 23 | Admin Settings | Admin | 6:55 |

### 2. Sections per page

The full list for each page is in the screen-by-screen breakdown below.

### 3. Header and navigation

- **Public header** (sticky, white or translucent, about 64 px tall, centred container about 780 px wide):
  - Left: logo tile (dark rounded square with a gold compass or ship's wheel icon) + "Maritime Heritage" (serif, bold) with "MUSEUM" underneath (small caps, gold, wide letter spacing).
  - Centre-left links: Home, What to see, Tickets & prices, Plan your visit. The active link is gold with a gold underline.
  - Right, signed out: "Sign in" (outline button, person icon) and "Book tickets →" (gold gradient button).
  - Right, signed in: a pill with an avatar circle and "My tickets" (later the first name, "Arjun", with initials "AM"), a sign-out icon button, and "Book tickets →".
  - On the home hero the header sits over the dark background (transparent with light text). It turns light after scrolling.
- **Scanner top bar** (dark): gold logo tile, "Gate scanner" with "GATE-VL1W · Main gate" underneath. On the right: a Wi-Fi status icon, a "Scanner" role pill, and a sign-out icon.
- **Admin shell:** a fixed dark navy sidebar (about 165 px wide) with the logo at the top. Items: Overview, Bookings, Tickets, Scan log, Visitors, Pricing, Staff, Settings. Pricing, Staff and Settings carry a small "S" badge, meaning super admin only. The active item has a gold left bar and a lighter background. The top bar shows the page title in serif on the left. On the right are a "Super admin" pill (gold outline) and a home icon button.

### 4. Footer (public pages)

- Dark navy background, three columns:
  - Brand: logo, a 3-line description ("Six library chambers, a decommissioned submarine and a light show…"), and three round icon buttons (compass, anchor, waves). The icon links are UNKNOWN.
  - VISIT: Home, What to see, Tickets & prices, Plan your visit, Staff sign in.
  - CONTACT: map pin "Harbour Front, Colaba, Mumbai 400005", phone "+91 22 4000 1234", clock "09:30 – 18:00, closed Mondays".
- A bottom copyright line is partly visible ("© 2026 Maritime Heritage Museum…"). Its exact text is UNKNOWN.
- The footer is not shown on the scanner or admin screens.

### 5. Buttons and their actions

| Button | Where | Action |
| --- | --- | --- |
| Book tickets → | Header, home CTA | Opens /book. Signed out, it redirects to sign-in. |
| Sign in | Header | Opens visitor sign-in |
| Book your tickets → / See what's inside | Home hero | Open /book and /what-to-see |
| Full details → | Home venues | Opens /what-to-see |
| Plan your visit | Home barcode panel | Opens /plan-your-visit |
| See the price list | Home CTA | Opens /tickets-prices |
| Book this venue → | What to see | Opens /book, probably with the venue preselected (UNKNOWN) |
| Indian national / Foreign national | Prices, admin pricing | Segmented toggle that switches the displayed rates |
| Start booking → | Prices | Opens /book |
| Book your visit → | Plan your visit | Opens /book |
| Send verification code → | Sign-in | Requests an OTP. Disabled until the number is valid. |
| Verify and continue → | OTP | Verifies the code, starts the session and returns to /book |
| ← Change number / Resend in 00:43 | OTP | Go back to the number, or resend after the countdown |
| Museum staff? Sign in here | Visitor sign-in | Opens /staff-login |
| Visitor sign in | Staff sign-in | Opens visitor sign-in |
| Remove / + Add another visitor | Wizard step 2 | Remove a visitor row, or add one (max 10) |
| ← Back / Continue → | Wizard | Change step. Continue validates first. |
| Confirm / pay | Wizard step 4 | Creates the booking. The label is UNKNOWN because the bottom of step 4 is never fully shown. |
| Print tickets / All my bookings / + Book another visit | Confirmation | Print the page, open /my-tickets, open /book |
| + New booking | My tickets | Opens /book |
| Cancel / View › | Booking card | Opens the cancel dialog, or opens the ticket detail |
| Keep booking / Yes, cancel it | Cancel dialog | Closes it, or cancels the booking |
| ← Back to my bookings / Print | Ticket detail | Go back, or print |
| Sign in | Staff sign-in | Authenticates and redirects by role |
| Venue, Direction, Room chips | Scanner | Set the gate context |
| Verify | Scanner | Submits the barcode |
| Clear | Scanner session panel | Clears the local session list |
| Refresh / Run expiry sweep | Admin overview | Reload KPIs, or expire tickets whose date has passed |
| View all / Full log | Admin overview | Open Bookings, or open Scan log |
| Reset / Save tariff | Admin pricing | Discard changes, or save them |
| + Add staff / edit / delete / Active toggle | Admin staff | Create, edit, remove, or activate and deactivate an account |
| Cancel / Create account / Remove account | Staff modals | Close, submit, or confirm delete |

### 6. Forms and fields

- **Visitor sign-in:** Mobile number\* (country-code select "+91 · In…" + number input, placeholder "98765 43210").
- **OTP:** six single-digit boxes. The next box gets focus automatically.
- **Wizard step 1:** Visit date\* (custom date picker). Venue multi-select cards (0–3).
- **Wizard step 2:** per visitor: Full name\* (placeholder "As printed on ID"), Category (Adult / Child / Senior), Nationality (Indian national / Foreign national).
- **Wizard step 3:** Full name\* (person icon), E-mail address\* (mail icon, hint "Your tickets are sent here"), Country\* (searchable select showing the dial code), State / region\* (searchable select), City\* (searchable select or text).
- **Staff sign-in:** Work e-mail\* (placeholder "you@museum.local"), Password\* (show/hide eye icon). A "Demo accounts" box lists super@museum.local / Super@123 and scanner@museum.local / Scan@123.
- **Scanner:** a monospaced barcode input, placeholder "Scan a ticket or type the code…".
- **Admin filters:** Search, Status, Venue (Bookings). Search, Visit date, Status, Venue (Tickets). Venue, Result (Scan log). Search visitors (Visitors).
- **Admin pricing:** 24 numeric inputs (4 areas × 3 categories × 2 nationality rates) with a ₹ prefix.
- **New staff account:** Full name\*, Work e-mail\*, Password\* (hint "At least 6 characters"), Role\* (select: Scanner, and probably Admin and Super admin), Gate access checkboxes (Library, Submarine, Lightshow; "Leave all unchecked to allow every venue").
- **Settings:** Museum name, Support e-mail, Support phone; Opens at, Closes at (time pickers), Weekly closing day (select); Advance window (days ahead), Max visitors (per booking); per-venue Bookable toggle + Daily capacity.

### 7. Modals and popups

- **Cancel this booking?** A warning icon, text naming the reference and date, and the buttons "Keep booking" and "Yes, cancel it" (crimson). The background is dimmed and blurred.
- **Booking detail** (admin): a large modal with the reference title and visitor name. It shows 4 stat tiles (Visit date, Booked on, Total paid, Payment ref "PAY-…"), a Contact card, a Delivery card (E-mail and SMS with timestamp chips), Places chips, and a grid of the booking's tickets.
- **New staff account** (form above).
- **Remove this staff account?** Text says the account "will lose access immediately. Their past scan records are kept." Buttons: Cancel and Remove account (crimson).
- **Toasts** (bottom-right, white card, green or red left border, close ×): "Verification code sent", "Mobile verified", "Booking confirmed", "Booking cancelled", "Expiry sweep complete", "Tariff updated" (with the subtext "1 price(s) saved. New bookings use them immediately."), "Staff account created", "Account deactivated", "Settings saved", "Welcome back, Arjun".

### 8. Dropdowns

Country code, custom date picker, Category (options show age ranges), Nationality, Country / State / City (each with a search box and a check mark on the selected row), admin Status (All statuses, Confirmed, Completed, Expired, Cancelled), admin Venue, Scan-log Result (All results, Allowed only, Denied only), Role, Weekly closing day. All are custom-styled, not native selects.

### 9. Tabs

- My tickets: **Upcoming** (count), **Live tickets** (count), **History** (count). The active tab is gold with an underline.
- Segmented toggles: Indian national / Foreign national. Scanner Direction: Auto / Entry / Exit. Scanner Venue: Library / Submarine / Light show. Scanner Room: 1–6.

### 10. Cards

- Venue teaser card: a coloured gradient header with an icon, title and subtitle; the body has a description, meta chips and "FROM ₹X / adult".
- Selectable venue card (wizard): the same card plus a round check in the corner, and a highlighted border when selected.
- Venue detail row (What to see): text on the left, and an "INSIDE" list card on the right.
- Tariff card: a coloured header, then Adult, Child and Senior rows with age ranges and prices.
- Info cards (Plan your visit): icon, small-caps label, serif value, caption.
- Basket card: a dark header ("Your basket" + date), Places chips, a visitors list, itemised lines, and a TOTAL.
- Admission ticket card: dark header ("ADMISSION TICKET", visitor name, category · nationality, status pill, date), a Code 128 barcode, a readable code ("MHM 7LAF BN4B GP4"), a ticket/booking reference, then one row per entitlement with a status pill and six chamber boxes for the library.
- Booking card (wallet): a date badge (gold square with "SEPT" and the day), reference + status pill, the full date, place chips, the visitor count, the price, Cancel and View, and a footer listing ticket holders.
- Scan result card: large, green (allowed) or crimson (denied), with sub-panels for Ticket, Library progress or This venue, and All access on this ticket.
- Admin KPI card: label, large number, caption, coloured icon tile.
- Staff card: avatar initials, name, e-mail, role pill, a Gate access panel, last signed in, an Active toggle, and edit and delete icons.

### 11. Tables

Admin Bookings, Tickets, Scan log and Visitors (columns are listed per screen below). Rows have light dividers and small-caps grey headers, on a white card with rounded corners. Pagination is not shown (UNKNOWN).

### 12. Images and icons

- No photographs anywhere. The visuals are gradients, icons, a stylised ticket in the hero, and generated barcodes.
- Line icons in the style of Lucide: user, clock, calendar, map-pin, phone, mail, lock, shield, anchor, book, sparkles, scan-barcode, ticket, printer, log-in, log-out, check, x, alert-triangle, info, chevrons, wifi, home, dollar-sign, pencil, trash.
- Venue icons: Library = book, Submarine = anchor, Light show = sparkles, Garden = map-pin or tree.
- A wavy SVG divider separates the dark hero from the cream content.

### 13. Fonts and typography

- **Display serif** (headings, prices, names): a high-contrast bold serif. It looks like **Fraunces** or a similar font (exact font UNKNOWN). Hero H1 is about 52 px, page H1 about 40 px, card titles 16–20 px.
- **Sans** (body, UI): it looks like **Inter**, 13–15 px body and 11–12 px captions.
- **Monospace** (barcodes, references, scanner input, price inputs): it looks like JetBrains Mono or IBM Plex Mono (UNKNOWN).
- **Eyebrow labels:** 10–11 px uppercase, wide tracking, gold ("THREE PLACES, ONE TICKET", "TARIFF", "BEFORE YOU COME").

### 14. Colours (hex values estimated)

| Token | Approx. hex | Used for |
| --- | --- | --- |
| Navy 950 | #0E1424 | Hero, footer, sidebar, scanner background, ticket headers |
| Navy 800 | #1A2238 | Dark panels, scanner cards |
| Cream | #FAF7F1 | Public and admin page background |
| White | #FFFFFF | Cards |
| Gold | #C9953F → #A9772B | Primary buttons (gradient), active nav, eyebrows |
| Gold light | #E8C77E | Hero accent line "under one roof." |
| Library ochre | #A87B2C | Library header, chips |
| Submarine teal | #1F8A78 | Submarine header, chips |
| Light show violet | #6A3FC4 | Light show header, chips |
| Garden slate | #2A3350 | Garden pass header |
| Success green | #1E9E5A | Allowed, Confirmed, "You're all set" banner |
| Danger crimson | #B4233C | Denied, Cancelled, destructive buttons |
| Info blue | #E4EEFB bg / #3B6FB6 | Info callouts ("Development mode", tariff note) |
| Warning amber | #FBF1DC bg | "Before you confirm", "1 unsaved change" |
| Text | #141A2A / #5B6275 | Headings / secondary text |

### 15. Spacing

A 4 px base is likely. Public content sits in a container about 780–800 px wide. Sections are separated by about 80–100 px vertically. Cards have 16–24 px padding, grid gaps are 16–24 px, and form rows about 16 px. Admin content fills the width next to the sidebar, with about 20 px padding.

### 16. Borders, radius and shadows

Cards: about 14–16 px radius, 1 px warm-grey border, soft large shadow. Buttons: about 10 px radius. Chips and pills: fully rounded. Inputs: about 10 px radius, with a gold 2 px focus ring and a crimson border when invalid. The hero ticket and the confirmation banner have deeper shadows. Scan result cards have a coloured 1–2 px border with a glow.

### 17. Desktop and mobile behaviour

Only desktop is recorded (1024 px wide). **Mobile layouts are UNKNOWN.** We will design reasonable breakpoints: stack columns, turn the header into a hamburger menu, collapse the admin sidebar into a drawer, and move the basket under the form.

### 18. Animations and transitions

- Cross-fade between pages.
- The header changes background on scroll.
- Buttons shift and brighten on hover. Nav items show a hover underline.
- Dropdowns and the date picker open with fade and scale.
- Modals fade in with a blurred backdrop.
- Toasts slide in from the bottom-right.
- Venue cards animate their border and check when selected.
- Stepper circles turn into green checks. The connector line fills.
- The scan result card swaps colour with a glow.
- The dashboard revenue line has a hover tooltip ("₹0 28 Aug").
- FAQ accordion chevrons rotate.

### 19. Loading states

- A centred spinner with a caption: "Fetching your tickets…" (after checkout), "Building the overview…" (admin), "Loading ticket…" (ticket detail).
- Buttons are disabled (pale gold) until the form is valid.

### 20. Empty states

- History tab: a ticket icon tile, "Nothing in your history yet", "Past and cancelled bookings collect here."
- Scanner session panel: "Scans from this shift appear here."
- Scanner idle: "Ready to scan · Room 1 · auto entry/exit".
- Ticket detail: "Not scanned yet · Show this barcode at the gate to begin your visit."
- Staff card: "Never signed in".
- Basket: "No date chosen yet", "No venues added".

### 21. Error states

- Inline field errors in red under the field: "Enter the visitor's full name", "Enter your state or region", "Enter your city", "Choose the day you want to visit".
- OTP: "Incorrect code. 4 attempt(s) left." The boxes turn red and are cleared.
- Staff sign-in: a red alert, "Incorrect e-mail or password", closable.
- Scanner denial reasons: Unknown barcode, Ticket cancelled, Wrong day, Ticket expired, Not booked here, Already inside, Still inside another room, Still inside another venue, Room already visited, Already completed, No entry recorded.
- A route guard redirects to sign-in when the visitor is not signed in.

### 22. User interactions

- Click, type, and choose from searchable dropdowns.
- Keyboard focus moves through the OTP boxes.
- "Wireless readers work anywhere on this page — no need to click the field first": the scanner captures keystrokes globally.
- Toggles and checkboxes.
- Hover tooltip on the chart.
- An accordion on the FAQ.
- Print.

### 23. Navigation flow

```mermaid
flowchart LR
  H[Public pages] -->|Book tickets| G{Signed in?}
  G -->|No| S[Mobile sign-in] --> O[OTP] --> B[Booking wizard 1-4]
  G -->|Yes| B
  B --> C[Confirmation] --> W[My tickets] --> T[Ticket detail]
  H -->|Staff sign in| L[Staff login]
  L -->|scanner| SC[Gate scanner]
  L -->|super admin| A[Admin overview]
```

Staff login redirects by role. Signing out returns the user to the matching sign-in page.

### 24. Data that appears dynamic

Venues and their content, the tariff (prices by area, category and nationality), opening hours, the closing day, the advance window, max visitors, capacity, the basket and its totals, OTP codes, bookings, tickets, barcodes, entitlement and chamber progress, scan events, the session scan list, KPIs and charts, visitors, staff, delivery status, and the payment reference.

### 25. Features that need a backend

- OTP sign-in with rate limits and attempt counts.
- Server-side pricing: the client never sends an amount (stated in test 18).
- Booking creation with ticket and barcode issuance.
- E-mail and SMS delivery status.
- Cancellation.
- Wallet queries.
- Scan validation with the chamber and venue state machine.
- Scan audit log.
- Role-based staff auth with gate restriction.
- Admin KPIs, charts and lists.
- Tariff editing.
- Staff CRUD.
- Settings.
- A scheduled job that expires tickets, plus "Run expiry sweep".

### 26. Features that can stay frontend-only

- Static marketing copy: hero, how it works, FAQ, gate rules (optionally served by the API).
- Nav and scroll effects.
- The date-picker UI (it still needs the closing day and window from the API).
- The wizard step state and the running basket display (a server quote confirms it).
- The toast system and modals.
- Barcode rendering from the code string.
- Print styles.
- The scanner session list (kept in memory; "Clear" is local).
- Nationality toggles on the price page.

## Screen-by-screen breakdown

Every screen has the same fields. "Responsive" is our proposal wherever the video shows only desktop.

### S1. Home

- **Route:** `/`
- **Purpose:** introduce the three venues and the one-barcode idea, then push the visitor to book.
- **Elements, top to bottom:**
  1. Dark hero with the header over it. A pill says "Open Tuesday – Sunday · 09:30 to 18:00". The H1 reads "Four centuries / of the harbour, / under one roof." (last line gold). A paragraph follows. Buttons: "Book your tickets →" (gold) and "See what's inside" (ghost). A stats row shows 6 Library chambers, 1 Real submarine, 35 Minute light show. On the right is a tilted mock ticket card: gold "ADMISSION TICKET" header, visitor "A. Sharma", four coloured venue chips, a barcode and the code "MHM 7KQ2 X9F4". A wavy divider closes the hero.
  2. "THREE PLACES, ONE TICKET / What you can visit" with a "Full details →" link. Three venue teaser cards (Heritage Library, Submarine Walkthrough, Light & Sound Show).
  3. A wide "Garden & campus pass — always included" strip with the text "FROM ₹50".
  4. "BOOKING TAKES A MINUTE / How it works": three step cards (01 Verify your mobile, 02 Pick a day and places, 03 Get your barcode), each with a dark icon tile.
  5. A dark rounded panel, "GOOD TO KNOW / How the barcode works", with a paragraph and a "Plan your visit" button on the left and four icon rule rows on the right.
  6. A cream CTA card, "Ready when you are", with a paragraph and the buttons "Book tickets →" and "See the price list".
  7. Footer.
- **Layout:** centred container. The hero is split about 60/40. Venue cards sit in a 3-column grid. The barcode panel is split 50/50.
- **Actions and results:** the CTAs navigate (see the buttons table).
- **API:** `GET /api/venues` (teasers and "from" prices), `GET /api/settings/public` (hours and closing day for the pill).
- **Database:** venues, tariffs, settings.
- **Responsive:** the hero stacks and the ticket card moves below the text. Grids become 1 column.
- **Animation:** a subtle float or tilt on the hero ticket (UNKNOWN whether it animates), a fade-in on sections, and the header background change on scroll.

### S2. What to see

- **Route:** `/what-to-see`
- **Purpose:** the venue catalogue (test 02 says it is "served from the API").
- **Elements:**
  - Eyebrow "THE COLLECTION", H1 "Three places to visit", and an intro line.
  - For each venue: icon tile, serif title, subtitle, description, chips (duration "About 90 minutes", rule "6 chambers · each entered once" or "One entry, one exit", price "₹120 Indian · ₹600 non-Indian"), and a "Book this venue →" button.
  - On the right, an "INSIDE" card with a bullet list. The library lists Chamber I–VI with names, followed by a gold callout "One entry per chamber".
- **Layout:** each venue is a 2-column row, text on the left and the INSIDE card on the right.
- **API:** `GET /api/venues?include=highlights,chambers,prices`.
- **Database:** venues, venue\_highlights, venue\_rooms, tariffs.
- **Responsive:** each row stacks.
- **Animation:** hover lift on the buttons.

### S3. Tickets & prices

- **Route:** `/tickets-prices`
- **Purpose:** the public tariff (test 03: "every price comes from the super admin's price rules").
- **Elements:**
  - Eyebrow "TARIFF", H1 "Tickets & prices", and an intro line.
  - An Indian national / Foreign national segmented toggle.
  - Four tariff cards in a 2×2 grid: Garden & Campus Pass ("Included with every booking"), Heritage Library, Submarine Walkthrough, Light & Sound Show. Each has Adult 18–59, Child 3–17 and Senior 60+ rows.
  - A "Worked example" info card.
  - Three policy chips: "Free entry for children under 3", "Same-day bookings allowed until 16:00", "Unused tickets expire after the visit day".
  - A "Start booking →" button.
- **Actions:** the toggle swaps every price to the foreign rate without reloading (for example Garden adult ₹50 → ₹300).
- **API:** `GET /api/tariff`.
- **Database:** tariffs, venues, settings.
- **Responsive:** the grid becomes 1 column.
- **Animation:** the toggle thumb slides and prices cross-fade (UNKNOWN).

### S4. Plan your visit

- **Route:** `/plan-your-visit`
- **Purpose:** practical information.
- **Elements:**
  - Eyebrow "BEFORE YOU COME" and H1 "Plan your visit".
  - Three info cards: Opening hours "09:30 – 18:00 / Closed on Mondays", Book ahead "Up to 60 days / Same-day booking allowed", Group size "10 per booking / Larger groups: contact us".
  - A dark "At the gate" panel with four numbered rules.
  - "Questions we get asked": a 7-item FAQ accordion (Can I re-enter a library chamber? / What if I only want to walk the garden? / I did not use my ticket. Can I use it tomorrow? / How do I show my ticket? / Do children need their own ticket? / Which price applies to me? / plus one more). The answer text is never shown open, so it is UNKNOWN.
  - An address card: pin "Harbour Front, Colaba, Mumbai 400005", directions and access text, and a "Book your visit →" button.
- **API:** `GET /api/settings/public` (hours, window, max visitors). FAQ content can be static or come from the CMS (UNKNOWN).
- **Database:** settings, and faqs (optional).
- **Animation:** the accordion expands and the chevron rotates.

### S5. Visitor sign-in (mobile)

- **Route:** `/sign-in` (with `?redirect=/book`)
- **Purpose:** identify visitors by mobile number with no password (test 05: "/book redirects to sign-in").
- **Elements:**
  - Left: a dark card with a gold logo tile, the headline "One number. / One barcode. / Three places.", a paragraph, and three feature rows ("Codes expire in five minutes", "All your bookings in one wallet", "Tickets by e-mail and SMS instantly").
  - Right: a white card with a gold phone icon, "Sign in to book", a subtitle, Mobile number\* (country-code select + number input), the "Send verification code →" button, a consent line, and a "Museum staff? Sign in here" pill.
- **Actions:** submitting sends the OTP, shows the toast "Verification code sent", and moves to S6.
- **API:** `POST /api/auth/otp/request`.
- **Database:** otp\_codes, visitors.
- **Responsive:** the dark card sits above the form, or is hidden.

### S6. OTP entry

- **Route:** `/sign-in` (step 2, same page)
- **Elements:**
  - A lock icon, "Enter your code", "Sent to +91 9876500001".
  - A blue "Development mode" callout: "SMS delivery is not configured, so here is your code: 375130". This is shown only when SMS is disabled.
  - Six digit boxes.
  - An error line: "Incorrect code. 4 attempt(s) left."
  - "Verify and continue →", "← Change number", and "Resend in 00:43" (countdown).
- **Actions:** a wrong code gives a red error, clears the boxes and lowers the attempt count. A correct code shows the toast "Mobile verified", the header switches to the signed-in state, and the page redirects to /book (test 08: "JWT issued, session persisted").
- **API:** `POST /api/auth/otp/verify` returns a token and the visitor.
- **Database:** otp\_codes (hash, attempts, expires\_at), visitors, personal\_access\_tokens.
- **Animation:** focus moves automatically between boxes, and paste fills all six. A shake on error is UNKNOWN.

### S7–S10. Booking wizard

- **Route:** `/book` (the step is kept in state or in a query string such as `?step=2`; UNKNOWN which)
- **Purpose:** a four-step booking flow with a sticky basket.
- **Shared elements:**
  - H1 "Book your visit" and "Four short steps. Your tickets arrive by e-mail and SMS."
  - A stepper: 1 Date & places, 2 Visitors, 3 Your details, 4 Review & pay. Done steps show green checks and the current step is a gold circle.
  - A right-hand "Your basket" card: the date, place chips, the visitors with category and nationality, itemised lines ("Heritage Library · adult / ₹120 × 1 … ₹120"), and "TOTAL / Taxes included".
- **Step 1: Date & places.**
  - "When are you coming?" with the hint "…The museum is closed on Mondays."
  - The Visit date\* custom calendar: month navigation, past days and Mondays struck through, and the shortcuts Today, Tomorrow and This weekend.
  - "Where do you want to go?" with the hint "Pick any combination — or none at all for the garden alone." and an "N of 3 selected" counter.
  - Three selectable venue cards and a note that the garden pass is always included.
  - Validation: "Choose the day you want to visit".
- **Step 2: Visitors.**
  - "Who is coming?" with the hint "Every visitor gets their own barcode…" and a counter "2 / 10".
  - Visitor cards ("Visitor 1 ₹520", Remove): Full name\*, Category, Nationality.
  - "+ Add another visitor" (dashed).
  - Validation: "Enter the visitor's full name".
- **Step 3: Your details.**
  - "Tickets go to this e-mail and to +91 …".
  - Full name\*, E-mail\*, Country\* (searchable, shows the dial code), State / region\*, City\*.
  - An info callout: the country sets the default rate, and it can be overridden per visitor on step 2.
  - Test 16 says a malformed e-mail is refused.
- **Step 4: Review & pay.**
  - A visit date header card with a "3 tickets" pill.
  - Places you will visit and "Confirmation goes to" (name, e-mail, phone, city/state/country).
  - A visitors list (each with category and nationality pills and a price).
  - A PAYMENT SUMMARY: every line, then subtotals (Garden & campus pass, Venue admissions) and "AMOUNT PAYABLE / All taxes included" ₹1,150.
  - An amber "Before you confirm" note.
  - Trust icons: Secure checkout, Instant e-mail, SMS confirmation, Barcode per visitor.
  - The confirm button is below the recorded area (label UNKNOWN).
- **Actions and results:**
  - Every change reprices the basket.
  - Continue validates the step and marks it done.
  - Confirm creates the booking and routes to S11, which shows the spinner "Fetching your tickets…".
- **API:**
  - `GET /api/booking/config` (window, closing day, max visitors, bookable venues).
  - `POST /api/bookings/quote` (server-side pricing).
  - `GET /api/geo/countries|states|cities`.
  - `POST /api/bookings`.
- **Database:** bookings, booking\_items, tickets, ticket\_entitlements, visitors, tariffs, settings, venues (capacity).
- **Responsive:** the basket becomes a collapsible bar at the bottom or sits below the form. Stepper labels are hidden and only the numbers remain.
- **Animation:** stepper transitions, card selection, dropdown open, and the basket total updating.
- **Open question:** there is **no visible payment gateway**. A payment reference ("PAY-2GJHP9FVKB") appears in admin, so payment looks simulated. See the unknowns section.

### S11. Booking confirmation

- **Route:** `/bookings/{reference}/confirmation`
- **Elements:**
  - A green banner with a check tile, "You're all set", "3 tickets issued for … We sent everything to …", and a REFERENCE box "MHM-2MGU-JUVX".
  - Buttons: Print tickets, All my bookings, + Book another visit.
  - "Your tickets": a 2-column grid of admission ticket cards.
  - A Payment summary card with a green "Paid" pill and the PAY reference.
  - The toast "Booking confirmed".
- **API:** `GET /api/bookings/{reference}`.
- **Responsive:** the ticket grid becomes 1 column.

### S12. My tickets (wallet)

- **Route:** `/my-tickets`
- **Elements:**
  - H1 "My tickets" (later "Arjun's tickets" once the name is known), "+91 9876500001 · 4 bookings", and "+ New booking".
  - Tabs: Upcoming (booking cards), Live tickets (a grid of every valid ticket card), History (empty state).
  - Booking card actions: Cancel opens the modal; View opens the ticket detail.
  - After a cancellation: the toast "Booking cancelled", the card leaves Upcoming, and the counts update.
- **API:** `GET /api/me/bookings?scope=upcoming|history`, `GET /api/me/tickets?live=1`, `POST /api/me/bookings/{ref}/cancel`.
- **Responsive:** cards go full width and the actions wrap.

### S13. Ticket detail

- **Route:** `/my-tickets/{ticketCode}`
- **Elements:**
  - "← Back to my bookings" and "Print".
  - An optional banner, for example "Fully used · Every place on this ticket has been visited…".
  - Left: the ticket card. Chamber boxes are ticked green, there is a progress bar, and each venue row shows "In 10:34:47 pm / Out 10:34:51 pm".
  - Right: "Entry history", a timeline of Entered and Exited events with timestamps (or the empty state), followed by "WHAT IS STILL AVAILABLE" per venue ("6 rooms left", "Available", "Completed", "All rooms visited").
- **API:** `GET /api/me/tickets/{code}` (with scans).
- **Database:** tickets, ticket\_entitlements, ticket\_room\_visits, scan\_events.

### S14. Staff sign-in

- **Route:** `/staff-login`
- **Purpose:** e-mail and password login for scanners, admins and super admins. The public header stays visible.
- **Elements:** a centred card with a dark logo tile, "Staff sign in", "Gate scanners, admins and super admins.", Work e-mail\*, Password\* (eye toggle), a "Sign in" button with a login icon, the demo accounts box, and "Visiting the museum? Visitor sign in".
- **Actions:**
  - Bad credentials show the generic error "Incorrect e-mail or password" and never say whether the account exists (test 27).
  - A scanner lands on `/scanner` (test 28). A super admin lands on `/admin` (test 60).
  - A gate-restricted scanner (for example submarine.gate@museum.local) sees only its venues (test 59).
- **API:** `POST /api/staff/login`, `POST /api/staff/logout`, `GET /api/staff/me`.
- **Database:** staff\_users, staff\_venue\_access, personal\_access\_tokens.
- **Note:** the demo accounts box should appear only in local or dev builds (our assumption).

### S15. Gate scanner console

- **Route:** `/scanner`
- **Purpose:** a dark, high-contrast console for handheld gate staff. The server decides every scan and writes it to an audit log.
- **Layout:** a main column (about 490 px) and a right column "This session" (about 205 px), both on a navy background.
- **Elements:**
  - Config card: VENUE chips (Library, Submarine, Light show, filtered by gate access), a DIRECTION segmented control (Auto, Entry, Exit), ROOM chips 1–6 (shown only for the Library), and the hint "Auto mode decides entry or exit from what the ticket has already done at this gate."
  - Result area: idle shows a dashed box with a barcode icon, "Ready to scan" and "Room 1 · auto entry/exit". A result shows a card with a tick or cross tile, "ENTRY ALLOWED / EXIT RECORDED / ENTRY DENIED", a serif headline (visitor name or reason), a detail line, the barcode and time in the top right, a TICKET panel (category · nationality, ticket ref), a LIBRARY PROGRESS panel ("N of 6 rooms visited" + 6 cells: green done, gold current, grey untouched) or a THIS VENUE panel (Pending, Inside, Completed), and ALL ACCESS ON THIS TICKET chips (for example "Heritage Library 0/6").
  - Barcode card: a monospaced input, a Verify button, and the hint "Wireless readers work anywhere on this page…".
  - The session list: newest first, a green or red icon, the name, the reason, and the time. It has a "Clear" button, the counts "N allowed · M denied", and the footer "Every scan is logged for audit".
- **Decision rules observed (tests 29–59):**

| Result | Code shown in video | Trigger |
| --- | --- | --- |
| Unknown barcode | NOT\_FOUND | Code never issued |
| Ticket cancelled | CANCELLED | Booking was cancelled or refunded |
| Wrong day | WRONG\_DATE | Valid on another date |
| Ticket expired | EXPIRED | The visit date has passed |
| Not booked here | VENUE\_NOT\_BOOKED | The venue is not on the ticket |
| Entry allowed · Library room N | — | First entry to that room |
| Already inside | ALREADY\_INSIDE | Entry scanned twice at the same room |
| Still inside another room | INSIDE\_ANOTHER\_ROOM | Entry at room 2 while still in room 1 |
| Still inside another venue | INSIDE\_ANOTHER\_VENUE | Entry at the Submarine while still in the Library |
| Exit recorded · "5 room(s) left" | — | Exit from the current room |
| Room already visited | ROOM\_ALREADY\_USED | Re-entering a room already completed |
| Already completed | VENUE\_COMPLETED | Library after all 6 rooms, or Submarine or Light show re-entry |
| No entry recorded | NOT\_INSIDE | Exit without an entry |
| Exit recorded · all 6 rooms complete | — | The last library room: "library now closed for this ticket" |

- **Also seen:** the Library, Submarine and Light show are tracked separately. Finishing the library does not block the other two. Entitlements are per ticket (per visitor), not per booking (test 57). Auto direction toggles entry and exit based on state.
- **API:** `POST /api/scanner/scan {barcode, venue, room?, direction}` returns a decision plus the ticket snapshot. `GET /api/scanner/context` returns the gate, the allowed venues and the room count.
- **Database:** scan\_events, tickets, ticket\_entitlements, ticket\_room\_visits, gates, staff\_venue\_access.
- **Responsive:** made for handhelds. On narrow screens the session list moves below the result.
- **Animation:** result card colour swap with a glow and pop. The input refocuses automatically after each scan. Sound is UNKNOWN.

### S16. Admin Overview

- **Route:** `/admin`
- **Elements:**
  - "Today at the museum" with the date, and the buttons Refresh and Run expiry sweep.
  - KPI cards: Today's bookings (5 · "10 tickets issued"), Today's revenue (₹11,400 · "₹17,430 all time"), Scans today (30 · "Entries and exits"), Inside right now (0 · "8 upcoming bookings").
  - Chart cards: "Revenue, last 14 days" (area and line with a hover tooltip), "Visitor mix" (a donut of Adult, Child and Senior with counts and percentages, plus Indian 17 and Non-Indian 12), "Venue demand" (bars for Heritage, Submarine and Light), "Gate activity" (a line with "18 allowed · 12 denied"), "Ticket states" (pills for Cancelled, Active, Partly used, Expired and Fully used, with counts).
  - Latest bookings (8 rows: reference, status pill, name, visitor count, date, amount, "3m ago") with "View all". Latest scans (icon, name · room, outcome, venue icon, time) with "Full log".
- **Note:** test 61 says the charts are "drawn from scratch in SVG".
- **Loading:** "Building the overview…". Run expiry sweep shows the toast "Expiry sweep complete".
- **API:** `GET /api/admin/overview`, `POST /api/admin/tickets/expire-sweep`.

### S17. Admin Bookings and the booking detail modal

- **Route:** `/admin/bookings` (the modal can be `?ref=` or a nested route)
- **Elements:**
  - A filter card: Search ("Reference, name, e-mail, mobile or barcode…", clearable), Status, and Venue.
  - A table: Reference (plus the created date and time), Visitor (name and e-mail), Visit date, Places (icon chips), Guests, Amount, Status.
- **Actions:** clicking a row opens the detail modal (see modals). Search and filters update the list live.
- **API:** `GET /api/admin/bookings?search=&status=&venue=&page=`, `GET /api/admin/bookings/{ref}`.

### S18. Admin Tickets

- **Route:** `/admin/tickets`
- **Elements:**
  - Filters: Search, Visit date, Status, Venue.
  - A table: Barcode (plus the ticket ref), Visitor (name and category · nationality), Visit date, Access (venue icons, or "Garden only"), Library rooms ("6/6" with a progress bar, or —), Status (Active, Partly used, Fully used, Cancelled, Expired).
- **API:** `GET /api/admin/tickets?…`

### S19. Admin Scan log

- **Route:** `/admin/scans`
- **Elements:**
  - KPI cards: Scans on this page (25), Allowed (18), Denied (7).
  - Filters: Venue, Result.
  - A table: Result icon, Visitor / Barcode, Where ("Library · Room 1"), Direction pill, Outcome (message + red reason label such as "Already completed"), Scanned by (staff name + gate code), When.
- **API:** `GET /api/admin/scans?venue=&result=&page=`.

### S20. Admin Visitors

- **Route:** `/admin/visitors`
- **Elements:** a search box ("Name, e-mail, mobile, city or country…") and a table: Visitor (avatar initials, name, e-mail), Mobile, From, Rate (Indian or Non-Indian pill), Bookings, Lifetime value, Joined.
- **API:** `GET /api/admin/visitors?search=`.

### S21. Admin Pricing (super admin)

- **Route:** `/admin/pricing`
- **Elements:**
  - A blue callout: "You control every price in the system… existing bookings keep the price they were sold at."
  - A nationality toggle.
  - An "N unsaved change" pill, and the buttons Reset and Save tariff.
  - Four tariff cards with ₹ inputs. A changed input is highlighted and shows the old value struck through.
  - A footer: "Tariff last changed 2 Sept, 10:36 pm" and "24 price rules · 4 priceable areas × 3 categories × 2 rates".
- **Actions:** Save shows the toast "Tariff updated · 1 price(s) saved". Reset discards the changes.
- **API:** `GET /api/admin/tariff`, `PUT /api/admin/tariff`.

### S22. Admin Staff (super admin)

- **Route:** `/admin/staff`
- **Elements:** "Staff accounts", with the subtitle "Scanners operate the gates; admins see the data; super admins control pricing and settings." and "+ Add staff". A 3-column grid of staff cards. Your own card carries a "You" pill and has no toggle or delete.
- **Actions:**
  - Create shows the toast "Staff account created".
  - The toggle deactivates an account (toast "Account deactivated"; the role pill reads "Deactivated").
  - Delete opens the confirm modal.
  - Edit (pencil) opens a modal whose content is UNKNOWN (probably the create form).
- **API:** `GET/POST /api/admin/staff`, `PATCH /api/admin/staff/{id}`, `DELETE /api/admin/staff/{id}`.

### S23. Admin Settings (super admin)

- **Route:** `/admin/settings`
- **Elements:** four cards.
  - Museum identity: name, support e-mail, support phone.
  - Opening hours: opens at, closes at, weekly closing day ("Blocked out in the visitor's date picker").
  - Booking rules: advance window 60 days, max visitors 10, and an info note that tickets always expire automatically.
  - Venue availability: each venue has a Bookable toggle and a Daily capacity (400, 600, 300).
- **Actions:** save shows the toast "Settings saved". The save button's position is UNKNOWN; it looks like autosave or a button at the bottom.
- **API:** `GET /api/admin/settings`, `PUT /api/admin/settings`.

### Epilogue flow (tests 78–79)

The same visitor signs in again with a new OTP and the toast "Welcome back, Arjun". The header shows "Arjun" and the heading becomes "Arjun's tickets". The Live tickets count drops once tickets are fully used. The ticket detail shows the full entry and exit timeline built from the scan log.

## A. Frontend architecture (Nuxt)

We will use one Nuxt app with three layouts. The public pages render on the server for SEO. The visitor, scanner and admin areas render in the browser behind route middleware.

```
frontend/
  nuxt.config.ts            # routeRules: public SSR, /book /my-tickets /scanner /admin ssr:false
  app.vue
  assets/css/main.css       # Tailwind v4 @theme tokens (colours, fonts, radius, shadows)
  layouts/
    public.vue              # SiteHeader + SiteFooter
    scanner.vue             # dark top bar, no footer
    admin.vue               # AdminSidebar + AdminTopbar
  pages/
    index.vue  what-to-see.vue  tickets-prices.vue  plan-your-visit.vue
    sign-in.vue  staff-login.vue
    book.vue
    bookings/[reference]/confirmation.vue
    my-tickets/index.vue  my-tickets/[code].vue
    scanner/index.vue
    admin/index.vue  admin/bookings.vue  admin/tickets.vue  admin/scans.vue
    admin/visitors.vue  admin/pricing.vue  admin/staff.vue  admin/settings.vue
  components/  (see F and G)
  composables/
    useApi.ts               # $fetch wrapper: base URL, bearer token, error normalisation
    useVisitorAuth.ts  useStaffAuth.ts
    useBookingWizard.ts     # step state, validation, debounced server quote
    useToast.ts  useConfirm.ts
    useScanner.ts           # global keystroke capture, submit, session list
    useCurrency.ts  useDate.ts
  stores/ (Pinia)
    visitor.ts  staff.ts  booking.ts  settings.ts
  middleware/
    visitor.ts              # no token -> /sign-in?redirect=
    staff.ts                # no staff token -> /staff-login
    role.ts                 # meta.roles: ['scanner'] | ['admin','superadmin'] | ['superadmin']
    guest.ts
  types/  api.ts (DTOs shared with the backend contract)
  utils/  validators.ts  format.ts
```

- **State:** Pinia stores for auth sessions and the wizard. The wizard is kept in `sessionStorage` so a refresh does not lose it.
- **Auth tokens:** Sanctum bearer tokens, kept in a cookie through `useCookie` (httpOnly is not possible from the client). We keep separate cookies for visitors and staff.
- **Validation:** client rules match the Laravel rules. Server 422 errors map onto fields.
- **Errors:** one API error shape `{message, code, errors?}`. 401 clears the session and redirects. 403 shows a toast. 5xx shows a toast with a retry.
- **Charts:** hand-written SVG components, as the video states. No chart library.
- **Barcodes:** Code 128 rendered to SVG in the browser (JsBarcode).

## B. Backend architecture (Laravel)

We will build a JSON-only API. It uses Sanctum personal access tokens, form requests for validation, API resources for output, services for domain logic, and enums for states.

```
backend/app/
  Enums/        BookingStatus, TicketStatus, EntitlementState, Category, Nationality,
                StaffRole, ScanDirection, ScanResult, DenyReason
  Models/       Visitor, OtpCode, StaffUser, Venue, VenueRoom, VenueHighlight, Tariff,
                Setting, Booking, BookingItem, Ticket, TicketEntitlement,
                TicketRoomVisit, ScanEvent, Gate, Delivery
  Http/
    Controllers/Api/Public/   VenueController, TariffController, SettingsController, GeoController
    Controllers/Api/Visitor/  OtpController, BookingController, QuoteController, WalletController
    Controllers/Api/Scanner/  ScanController, ContextController
    Controllers/Api/Admin/    OverviewController, BookingController, TicketController, ScanLogController,
                              VisitorController, TariffController, StaffController, SettingsController,
                              ExpirySweepController
    Requests/     one FormRequest per write endpoint
    Resources/    BookingResource, TicketResource, ScanEventResource, ...
    Middleware/   EnsureVisitor, EnsureStaffRole, EnsureStaffActive
  Services/
    OtpService            # generate, hash, throttle, attempts (5), 5-minute expiry
    PricingService        # the single source of prices, used by quote and create
    BookingService        # validate date/window/capacity, create booking, tickets, entitlements
    BarcodeService        # unique codes like "MHM 7LAF BN4B GP4", refs like MHM-2MGU-JUVX
    ScanDecisionService   # the state machine in S15; writes ScanEvent in one DB transaction
    NotificationService   # e-mail (Mail) + SMS (driver interface; log driver in dev)
    PaymentService        # simulated gateway, PAY-xxxx refs (see unknowns)
    DashboardService
  Jobs/          SendBookingConfirmation (queued)
  Console/       ExpireTickets command, scheduled daily at 00:05
  Policies/      BookingPolicy (visitor owns booking), StaffPolicy
  Exceptions/    render to {message, code, errors} JSON
```

- **Transactions and locking:** booking creation and scan decisions run inside `DB::transaction` with `lockForUpdate` on the ticket or the capacity row. This stops double entries and overbooking.
- **Rate limits:** `RateLimiter` on OTP requests (per number and per IP), on OTP verify, and on staff login.
- **Queues:** the database driver for e-mail and SMS jobs.
- **Testing:** Pest or PHPUnit feature tests that copy the 79 scenarios in the video.

## C. MySQL database design

| Table | Key columns | Notes |
| --- | --- | --- |
| visitors | id, mobile (unique, E.164), country\_code, name, email, country, state, city, default\_nationality, last\_login\_at, timestamps | Created on the first OTP verify |
| otp\_codes | id, mobile, code\_hash, attempts\_left (5), expires\_at (+5 min), consumed\_at, ip, created\_at | One active code per number |
| staff\_users | id, name, email (unique), password, role enum(scanner, admin, superadmin), is\_active, last\_login\_at, timestamps, soft deletes | Soft deletes keep the scan history |
| staff\_venue\_access | staff\_user\_id, venue\_id | No rows means all venues |
| gates | id, code ("GATE-VL1W"), name ("Main gate") | Linked to scan events. How a gate is assigned is UNKNOWN. |
| venues | id, slug (garden, library, submarine, lightshow), name, subtitle, description, icon, color, duration\_min, entry\_rule enum(always\_open, single, rooms), is\_priceable, is\_bookable, daily\_capacity, sort | The garden is always included and cannot be selected |
| venue\_rooms | id, venue\_id, number (1–6), name ("Charts & cartography…") | Library chambers |
| venue\_highlights | id, venue\_id, text, sort | The "INSIDE" lists |
| tariffs | id, venue\_id, category enum(adult, child, senior), nationality enum(indian, foreign), amount (int paise or rupees), updated\_by, updated\_at; unique(venue, category, nationality) | 24 rows |
| settings | key (pk), value JSON | name, email, phone, opens\_at, closes\_at, closing\_day, advance\_days, max\_visitors, same\_day\_cutoff |
| bookings | id, reference (unique "MHM-XXXX-XXXX"), visitor\_id, visit\_date, status enum(confirmed, completed, expired, cancelled), contact\_name, contact\_email, country, state, city, subtotal\_garden, subtotal\_venues, total, payment\_ref, paid\_at, cancelled\_at, timestamps | Index (visitor\_id, visit\_date) |
| booking\_venues | booking\_id, venue\_id | The selected places |
| booking\_items | id, booking\_id, ticket\_id, venue\_id, category, nationality, unit\_price, qty, line\_total | A price snapshot, so later tariff changes do not affect sold bookings |
| tickets | id, booking\_id, code (unique, 13 characters "MHM7LAFBN4BGP4"), short\_ref ("2MGU-JUVX-ESM"), holder\_name, category, nationality, visit\_date, status enum(active, partly\_used, fully\_used, cancelled, expired), timestamps | One per visitor |
| ticket\_entitlements | id, ticket\_id, venue\_id, state enum(pending, inside, completed), entered\_at, exited\_at, current\_room | Library progress lives in the next table |
| ticket\_room\_visits | id, ticket\_id, venue\_room\_id, entered\_at, exited\_at; unique(ticket, room) | Enforces one entry per chamber |
| scan\_events | id, ticket\_id (nullable), raw\_code, venue\_id, venue\_room\_id, direction, result enum(allowed, denied), reason\_code, message, staff\_user\_id, gate\_id, created\_at | The append-only audit log |
| deliveries | id, booking\_id, channel enum(email, sms), status, sent\_at, error | Shown in the booking detail |
| faqs (optional) | id, question, answer, sort | Only if FAQs become editable |
| personal\_access\_tokens, jobs, failed\_jobs | Laravel defaults | Sanctum and the queue |

Capacity is checked by counting the active tickets per venue per date, under a lock.

## D. API endpoint list

| Method | Path | Auth | Purpose |
| --- | --- | --- | --- |
| GET | /api/venues | public | Venues with highlights, rooms, from-prices |
| GET | /api/tariff | public | The full price grid |
| GET | /api/settings/public | public | Hours, closing day, window, max visitors, contact |
| GET | /api/geo/countries, /states?country=, /cities?state= | public | Searchable lists (a static dataset) |
| POST | /api/auth/otp/request | public, throttled | Send an OTP. Returns `dev_code` only in local |
| POST | /api/auth/otp/verify | public, throttled | Returns a token and the visitor |
| POST | /api/auth/logout | visitor | Revoke the token |
| GET | /api/me | visitor | Profile |
| GET | /api/booking/config | visitor | Blocked dates, window, max visitors, bookable venues |
| POST | /api/bookings/quote | visitor | Server-priced basket |
| POST | /api/bookings | visitor | Create the booking and tickets, simulate payment, queue delivery |
| GET | /api/me/bookings?scope=upcoming\|history | visitor | Wallet |
| GET | /api/me/bookings/{reference} | visitor (owner) | Confirmation data |
| POST | /api/me/bookings/{reference}/cancel | visitor (owner) | Only when unused and not in the past |
| GET | /api/me/tickets?live=1 | visitor | Live tickets |
| GET | /api/me/tickets/{code} | visitor (owner) | Ticket detail with scan history |
| POST | /api/staff/login | public, throttled | E-mail and password, returns a token, role and venues |
| POST | /api/staff/logout | staff | Revoke the token |
| GET | /api/staff/me | staff | Profile, role, venue access |
| GET | /api/scanner/context | scanner+ | Gate, allowed venues, rooms |
| POST | /api/scanner/scan | scanner+ | Decision and ticket snapshot |
| GET | /api/admin/overview | admin+ | KPIs, series, mix, latest |
| POST | /api/admin/tickets/expire-sweep | admin+ (UNKNOWN) | Run expiry now |
| GET | /api/admin/bookings, /api/admin/bookings/{ref} | admin+ | List with filters, and the detail |
| GET | /api/admin/tickets | admin+ | List with filters |
| GET | /api/admin/scans | admin+ | Audit log with filters |
| GET | /api/admin/visitors | admin+ | Visitor list |
| GET, PUT | /api/admin/tariff | superadmin | Read and bulk-update prices |
| GET, POST | /api/admin/staff | superadmin | List, create |
| PATCH, DELETE | /api/admin/staff/{id} | superadmin | Edit or toggle active, remove |
| GET, PUT | /api/admin/settings | superadmin | Settings and venue availability |

Error shape: `{"message": "...", "code": "VENUE_COMPLETED", "errors": {"field": ["..."]}}`. Status codes: 422 validation, 401 unauthenticated, 403 forbidden, 404, 409 conflict (capacity, cancelled), 429 throttled. A scan denial returns **200** with `result: denied`, because a denial is a valid decision and not an error.

## E. Authentication and authorisation

- **Visitors:** passwordless OTP by mobile. A 6-digit code, 5-minute expiry, 5 attempts, and a resend cooldown of about 45–60 s (the video counts down from 00:43+). The code is stored hashed. A Sanctum token uses the `visitor` guard and ability.
- **Staff:** e-mail and password (bcrypt). A Sanctum token uses the `staff` guard. Inactive accounts are refused. Failed login returns a generic message.
- **Roles:**
  - Scanner: `/scanner` only, limited to the venues in `staff_venue_access`.
  - Admin: overview, bookings, tickets, scan log, visitors (read). The sidebar "S" badge hides pricing, staff and settings.
  - Super admin: everything.
  - Whether a scanner can reach the admin, or an admin the scanner, is UNKNOWN. We will default to deny.
- **Ownership:** visitors can only read and cancel their own bookings and tickets (a policy check).
- **Server authority:** prices, totals, capacity, dates and scan decisions are always computed on the server.

## F. Component list (by feature)

| Area | Components |
| --- | --- |
| Site shell | SiteHeader, SiteNav, UserMenuPill, SiteFooter, BrandLogo |
| Home | HeroSection, HeroTicketMock, StatRow, WaveDivider, VenueTeaserGrid, GardenPassStrip, HowItWorksSteps, BarcodeRulesPanel, CtaCard |
| What to see | VenueDetailRow, InsideListCard, OneEntryCallout |
| Prices | NationalityToggle, TariffCard, TariffGrid, WorkedExampleCard, PolicyChips |
| Plan visit | InfoStatCard, GateRulesPanel, FaqAccordion, DirectionsCard |
| Visitor auth | AuthPromoPanel, MobileNumberForm, CountryCodeSelect, OtpForm, OtpInput, DevCodeCallout, ResendTimer |
| Booking | BookingStepper, StepDatePlaces, DatePicker, VenueSelectCard, StepVisitors, VisitorRow, StepDetails, StepReview, PaymentSummary, BasketCard, ConfirmBanner |
| Wallet | WalletTabs, BookingCard, DateBadge, TicketCard, EntitlementRow, ChamberCells, EntryTimeline, AvailabilityList, CancelBookingDialog |
| Staff auth | StaffLoginCard, DemoAccountsBox |
| Scanner | ScannerTopBar, GateConfigCard, VenueChips, DirectionSwitch, RoomChips, ScanIdleState, ScanResultCard, TicketInfoPanel, LibraryProgressPanel, VenueStatePanel, AccessChips, BarcodeInputCard, SessionLog |
| Admin shell | AdminSidebar, AdminTopbar, RoleBadge |
| Admin overview | KpiCard, RevenueAreaChart, DonutChart, BarChart, LineChart, TicketStatesCard, LatestBookingsList, LatestScansList |
| Admin lists | FilterBar, DataTable, BookingRow, TicketRow, ScanRow, VisitorRow, BookingDetailModal, PlaceIconChips, ProgressMini |
| Admin pricing | TariffEditorCard, PriceInput, UnsavedPill |
| Admin staff | StaffCard, StaffFormModal, RemoveStaffDialog, GateAccessChecklist |
| Admin settings | SettingsCard, TimeInput, VenueAvailabilityRow |

## G. Reusable base components (`components/ui`)

UiButton (primary gold, secondary outline, ghost, danger, icon; loading and disabled), UiInput (icon, prefix, error, hint), UiSelect / UiCombobox (searchable, check mark), UiCheckbox, UiToggle, UiSegmented, UiTabs, UiChip / UiPill (tones: neutral, gold, teal, violet, green, red, blue, amber), UiStatusBadge, UiCard, UiModal, UiConfirmDialog, UiToast + ToastHost, UiCallout (info, warning, success, error), UiSpinner / LoadingState, UiEmptyState, UiAvatar (initials), UiEyebrow, UiSectionHeading, UiIconTile, UiBarcode (Code 128 SVG), UiMoney, UiFormField (label, required mark, error).

## H. Required assets

- **Fonts:** the display serif (Fraunces is suggested, pending confirmation), Inter, and a monospace font (JetBrains Mono). All are on Google Fonts, or self-hosted with `@nuxt/fonts`.
- **Logo:** a compass or ship's-wheel mark in a rounded tile. It is **not provided**, so we need an SVG from you or we draw an original one.
- **Icons:** the Lucide icon set.
- **Favicon and OG image:** UNKNOWN (not visible), so we will create them.
- **Wave divider SVG:** we will draw it.
- **Seed content:** venue texts, chamber names, highlights, FAQ (the answers are UNKNOWN), address and contact details, and the demo staff accounts.
- No photos or video media are needed.

## I. Third-party libraries

| Side | Library | Why |
| --- | --- | --- |
| Frontend | nuxt, vue, typescript | Required stack |
| Frontend | tailwindcss v4 + @tailwindcss/vite | Styling |
| Frontend | @pinia/nuxt | State |
| Frontend | @vueuse/core | Keyboard capture, storage, debounce, click-outside |
| Frontend | nuxt-icon / @nuxt/icon with Lucide | Icons |
| Frontend | @nuxt/fonts | Fonts |
| Frontend | jsbarcode | Code 128 barcodes |
| Frontend | zod or vee-validate (optional) | Form validation |
| Frontend | date-fns | Date maths for the calendar |
| Backend | laravel/sanctum | Token auth |
| Backend | laravel/pint, pestphp/pest | Code style, tests |
| Backend | picqer/php-barcode-generator (optional) | Barcodes in e-mail and PDF |
| Backend | An SMS gateway SDK (Twilio or MSG91, UNKNOWN) | OTP and ticket SMS |
| Backend | barryvdh/laravel-dompdf (optional) | PDF tickets, if wanted |
| Backend | spatie/laravel-query-builder (optional) | Admin filters |
| Data | A countries, states and cities dataset (for example dr5hn/countries-states-cities-database) | Searchable location selects |

No chart library is needed, because the video says the charts are hand-drawn SVG.

## J. Unknown or unclear items

| # | Item | What the video shows | Proposed default |
| --- | --- | --- | --- |
| 1 | **Payment** | No gateway screen. The order is Review & pay, then "You're all set". Admin shows "PAY-2GJHP9FVKB" and a "Paid" pill. | A simulated payment service now, with a gateway (for example Razorpay) as a later phase |
| 2 | Step 4 confirm button label | Below the recorded area | "Confirm and pay ₹X →" |
| 3 | Mobile / responsive layouts | Desktop only | Our own breakpoints |
| 4 | Exact fonts and hex colours | Visual estimate only | Fraunces, Inter, JetBrains Mono, and the colour table in item 14 |
| 5 | Nationality override bug? | Sofia Rossi was set to "Foreign national" on step 2. After step 3 (country India) she shows as Senior · Indian and is charged ₹370. | Keep the per-visitor override and apply the country only as the default for new visitors. **Please confirm.** |
| 6 | FAQ answers | Never expanded | Write the answers from the stated rules |
| 7 | The 7th FAQ question | Partly scrolled past | Confirm from the video owner |
| 8 | Edit staff modal | The pencil is never clicked | Reuse the create form without the password |
| 9 | Admin role (not super admin) | Never signed in | Read-only access to the data pages |
| 10 | How gates are assigned | "GATE-VL1W · Main gate" shown | One gate per staff account, or a device setting |
| 11 | Settings save control | Only the toast is seen | An explicit Save button at the bottom |
| 12 | Admin table pagination | Not seen ("Scans on this page 25" hints at pages) | 25 per page with page controls |
| 13 | Footer icon links and copyright text | Unreadable | Social placeholders and "© 2026 …" |
| 14 | Same-day cutoff 16:00 | A chip on the prices page | Add it as a setting |
| 15 | Children under 3 free | A chip on the prices page | Not in the wizard categories. Children under 3 are not added as visitors. |
| 16 | SMS / e-mail provider | "Development mode" callout | A log driver in dev. Provider to be chosen. |
| 17 | Cancellation rules and refunds | "Cancelled and refunded" in the scanner. The cancel button shows on upcoming bookings. | Allow only when no ticket has been scanned and the date is today or later |
| 18 | Whether wizard state survives a reload | Not tested | Persist it in sessionStorage |
| 19 | Scanner sound or vibration | No audio | Optional short beep |
| 20 | The "S" badge in the sidebar | Beside Pricing, Staff, Settings | Marks super-admin-only items |
| 21 | The title cards and the test caption bar | Recording overlays | **Not built** |

## Development plan

The plan has nine phases. Each phase ends with something that runs and has its own tests. Backend tests are Pest feature tests. Frontend checks are manual walkthroughs against the matching video tests.

| Phase | Scope | Done when (independently testable) | Video tests |
| --- | --- | --- | --- |
| 0. Foundations | Monorepo `frontend/` + `backend/`. Nuxt + Tailwind v4 theme tokens and fonts. Laravel + MySQL + Sanctum. The error handler and JSON error shape. CORS. Seeders for venues, rooms, highlights, the 24-row tariff, settings and demo staff. | `php artisan migrate --seed` works. `GET /api/venues` returns 4 venues. Nuxt shows a styles test page. | — |
| 1. UI kit | All `components/ui` base components and the toast and confirm system, on a hidden `/_kit` page | Every variant renders. Keyboard and focus work in the dropdowns and modals. | — |
| 2. Public site | Header (scroll state), footer, Home, What to see, Tickets & prices (live toggle), Plan your visit (FAQ). Data from the public endpoints. Responsive. | All four pages match the video at 1024 px and work at 375 px. Prices change when the tariff table is edited in the DB. | 01–04 |
| 3. Visitor OTP auth | OTP request and verify, throttling, attempts, expiry, the dev-code callout, the resend timer, the visitor middleware and redirect, the signed-in header, logout | The `/book` redirect works. A wrong code decrements attempts. The right code gives a session that survives a refresh. Feature tests pass. | 05–08, 26 |
| 4. Booking wizard | Config endpoint, custom date picker (Mondays, past days, window), venue cards, visitors (max 10), details with geo selects, the server quote, the basket, the review, and create booking with a simulated payment, tickets, barcodes and a queued e-mail and SMS (log driver) | A booking for 3 visitors produces ₹1,150 and 3 unique barcodes, matching the video. A tampered amount is ignored. Capacity and closed-day checks return 422 or 409. | 09–19 |
| 5. Wallet | Confirmation page, My tickets tabs, ticket card with barcode, ticket detail with timeline, cancel dialog and endpoint, print styles | Cancelling moves the booking to History and voids its tickets. Another visitor's reference returns 404 or 403. | 20–25 |
| 6. Staff auth + gate scanner | Staff login with role redirect, the scanner layout, gate config, global keystroke capture, `ScanDecisionService` with every rule in S15, the scan audit log, gate-restricted accounts | A Pest test for each deny and allow reason, and a replay of the video sequence (6 chambers, submarine, light show) giving the same results | 27–59 |
| 7. Admin data | Admin shell and sidebar, role gating, Overview (KPIs + SVG charts), Bookings + detail modal, Tickets, Scan log, Visitors, filters and pagination, the expiry command, the scheduler and the sweep button | Admin sees the data pages. A scanner token gets 403. Past tickets become expired after the sweep. KPIs match the seeded data. | 60–69 |
| 8. Super admin controls | Pricing editor (dirty tracking, reset, save, price snapshot rule), Staff CRUD (create, deactivate, remove, gate access), Settings (identity, hours, rules, venue availability and capacity) wired into the wizard and date picker | A price change affects new quotes only. A deactivated scanner cannot log in. Turning a venue off hides it in the wizard. Changing the closing day updates the calendar. | 70–77 |
| 9. Polish and hardening | Animations and transitions, loading, empty and error states everywhere, accessibility pass, mobile pass, SEO meta, real SMS and e-mail providers, (optional) payment gateway, deployment docs | A full end-to-end run of all 79 video scenarios, plus Lighthouse checks on the public pages | 78–79 |

**Next step:** I'll wait for your approval, and your answers on the unknowns (especially #1 payment and #5 nationality), before starting Phase 0.
