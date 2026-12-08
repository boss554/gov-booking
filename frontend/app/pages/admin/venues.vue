<script setup lang="ts">
import type { Category, DataResponse, EntryRule, Nationality, Venue, VenueTheme } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'Venues', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const catalog = useVenueCatalog()
const { ask } = useConfirm()
const { errors, fromError, clear } = useFormErrors()

const { data: venues, refresh } = await useAsyncData('admin-venues', () => api<DataResponse<Venue[]>>('/admin/venues'), { transform: r => r.data, server: false })

const categories: Category[] = ['adult', 'child', 'senior']
const nationalities: Nationality[] = ['indian', 'foreign']
const blankPrices = () => ({ indian: { adult: 0, child: 0, senior: 0 }, foreign: { adult: 0, child: 0, senior: 0 } })

const open = ref(false)
const editing = ref<Venue | null>(null)
const saving = ref(false)
const form = reactive({
  name: '', short_name: '', subtitle: '', description: '', duration_minutes: 30 as number | null,
  icon: 'landmark', theme: 'blue' as VenueTheme, is_bookable: true, daily_capacity: null as number | null,
  entry_rule: 'single' as EntryRule, highlights: [] as string[], rooms: [] as string[],
  prices: blankPrices() as Record<Nationality, Record<Category, number>>,
})

function edit(venue?: Venue) {
  clear()
  editing.value = venue ?? null
  Object.assign(form, venue
    ? {
        name: venue.name, short_name: venue.short_name, subtitle: venue.subtitle, description: venue.description,
        duration_minutes: venue.duration_minutes, icon: venue.icon, theme: venue.theme, is_bookable: venue.is_bookable,
        daily_capacity: venue.daily_capacity ?? null, entry_rule: venue.entry_rule, highlights: [...venue.highlights],
        rooms: venue.rooms.map(r => r.name), prices: structuredClone(toRaw(venue.prices ?? blankPrices())),
      }
    : {
        name: '', short_name: '', subtitle: '', description: '', duration_minutes: 30, icon: 'landmark', theme: 'blue',
        is_bookable: true, daily_capacity: null, entry_rule: 'single', highlights: [''], rooms: ['', ''], prices: blankPrices(),
      })
  open.value = true
}

async function save() {
  saving.value = true
  clear()
  const body: Record<string, unknown> = {
    ...form,
    highlights: form.highlights.map(h => h.trim()).filter(Boolean),
    rooms: form.entry_rule === 'rooms' ? form.rooms.map(r => r.trim()) : undefined,
  }
  if (editing.value) delete body.entry_rule
  try {
    if (editing.value) await api(`/admin/venues/${editing.value.slug}`, { method: 'PATCH', body })
    else await api('/admin/venues', { method: 'POST', body })
    toast.success(editing.value ? 'Venue updated' : 'Venue added', 'The public site, booking and scanner use it straight away.')
    open.value = false
    await Promise.all([refresh(), catalog.load(true)])
  }
  catch (e) {
    const message = fromError(e)
    toast.error('Could not save the venue', message ?? 'Check the highlighted fields.')
  }
  finally {
    saving.value = false
  }
}

async function remove(venue: Venue) {
  const ok = await ask({
    title: 'Delete this venue?',
    message: `${venue.name} and its prices will be removed. Venues that already have bookings cannot be deleted — switch "Bookable" off instead.`,
    confirmLabel: 'Delete venue',
    danger: true,
  })
  if (!ok) return
  try {
    await api(`/admin/venues/${venue.slug}`, { method: 'DELETE' })
    toast.success('Venue deleted')
    await Promise.all([refresh(), catalog.load(true)])
  }
  catch (e) {
    toast.error('Could not delete', toApiError(e).message)
  }
}

const isGarden = computed(() => !!editing.value?.is_included)
const ruleOptions = [
  { value: 'single' as EntryRule, label: 'Single entry & exit', hint: 'Like the submarine and light show' },
  { value: 'rooms' as EntryRule, label: 'Numbered rooms, each once', hint: 'Like the library chambers' },
]
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-bold">Venues</h2>
        <p class="text-[13px] text-muted">Everything visitors can book. Changes appear on the public site, in booking, pricing and at the gates immediately.</p>
      </div>
      <UiButton icon="lucide:plus" @click="edit()">Add venue</UiButton>
    </div>

    <UiLoadingState v-if="!venues" />
    <div v-else class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article v-for="venue in venues" :key="venue.slug" class="overflow-hidden rounded-card bg-white shadow-card ring-1 ring-line" :class="{ 'opacity-70': !venue.is_bookable }">
        <header class="px-4 pt-4 pb-3 text-white" :class="VENUE_THEMES[venue.theme].header">
          <div class="flex items-start justify-between">
            <UiIconTile :icon="`lucide:${venue.icon}`" tone="glass" size="sm" />
            <UiPill v-if="venue.is_included" tone="dark" size="xs">Always included</UiPill>
            <UiPill v-else-if="!venue.is_bookable" tone="dark" size="xs">Not bookable</UiPill>
          </div>
          <p class="mt-3 font-display text-[15px] font-bold">{{ venue.name }}</p>
          <p class="text-[11px] text-white/75">{{ venue.subtitle }}</p>
        </header>
        <div class="space-y-2 p-4 text-[12px]">
          <p class="line-clamp-2 text-muted">{{ venue.description }}</p>
          <div class="flex flex-wrap gap-1.5">
            <UiPill v-if="venue.duration_minutes" size="xs" icon="lucide:clock">{{ venue.duration_minutes }} min</UiPill>
            <UiPill size="xs" icon="lucide:door-open">{{ venue.entry_rule === 'rooms' ? `${venue.rooms.length} rooms` : venue.entry_rule === 'single' ? 'Single entry' : 'Always open' }}</UiPill>
            <UiPill size="xs" icon="lucide:users">{{ venue.daily_capacity ? `${venue.daily_capacity}/day` : 'No limit' }}</UiPill>
          </div>
          <p class="text-muted">Adult: <strong class="text-ink">{{ formatInr(venue.prices?.indian.adult) }}</strong> Indian · <strong class="text-ink">{{ formatInr(venue.prices?.foreign.adult) }}</strong> foreign</p>
        </div>
        <footer class="flex justify-end gap-1 border-t border-line px-3 py-2">
          <UiButton variant="ghost" size="sm" icon="lucide:pencil" @click="edit(venue)">Edit</UiButton>
          <UiButton v-if="!venue.is_included" variant="ghost" size="sm" icon="lucide:trash-2" @click="remove(venue)">Delete</UiButton>
        </footer>
      </article>
    </div>

    <UiModal v-model:open="open" :title="editing ? `Edit ${editing.name}` : 'Add a venue'" subtitle="Visitors see this on What to see, Tickets & prices and in the booking wizard." width="lg">
      <form id="venue-form" class="space-y-5" @submit.prevent="save">
        <div class="grid gap-3 sm:grid-cols-2">
          <UiFormField label="Name" required :error="errors.name"><UiInput v-model="form.name" placeholder="Naval Art Gallery" /></UiFormField>
          <UiFormField label="Short name" required hint="Used on chips, the scanner and scan messages" :error="errors.short_name"><UiInput v-model="form.short_name" placeholder="Gallery" /></UiFormField>
          <UiFormField label="Subtitle" required :error="errors.subtitle" class="sm:col-span-2"><UiInput v-model="form.subtitle" placeholder="Paintings of the fleet" /></UiFormField>
          <UiFormField label="Description" required :error="errors.description" class="sm:col-span-2">
            <textarea v-model="form.description" rows="3" maxlength="1000" class="w-full rounded-control border border-line bg-white px-3 py-2 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
          </UiFormField>
          <UiFormField label="Duration (minutes)" :error="errors.duration_minutes"><UiInput v-model.number="form.duration_minutes" type="number" min="1" /></UiFormField>
          <UiFormField label="Daily capacity" hint="Leave empty for no limit" :error="errors.daily_capacity"><UiInput v-model.number="form.daily_capacity" type="number" min="1" placeholder="No limit" /></UiFormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <UiFormField label="Icon">
            <div class="flex flex-wrap gap-1.5">
              <button
                v-for="icon in VENUE_ICONS" :key="icon" type="button" :aria-label="icon" :aria-pressed="form.icon === icon"
                class="flex size-9 items-center justify-center rounded-lg ring-1 transition"
                :class="form.icon === icon ? 'bg-secondary-950 text-white ring-secondary-950' : 'bg-white text-muted ring-line hover:text-ink'"
                @click="form.icon = icon"
              >
                <Icon :name="`lucide:${icon}`" class="size-4" />
              </button>
            </div>
          </UiFormField>
          <UiFormField label="Colour">
            <div class="flex flex-wrap gap-2">
              <button
                v-for="(theme, key) in VENUE_THEMES" :key="key" type="button" :aria-label="theme.label" :title="theme.label"
                class="size-9 rounded-full ring-offset-2 transition" :class="[theme.header, form.theme === key ? 'ring-2 ring-secondary-950' : '']"
                @click="form.theme = key"
              />
            </div>
          </UiFormField>
        </div>

        <div v-if="!isGarden" class="grid gap-4 sm:grid-cols-2">
          <UiFormField label="How entry works" :hint="editing ? 'Fixed after the venue is created' : undefined" :error="errors.entry_rule">
            <UiSelect v-model="form.entry_rule" :options="ruleOptions" :disabled="!!editing" />
          </UiFormField>
          <UiFormField label="Bookable">
            <div class="flex h-11 items-center gap-2 text-sm"><UiToggle v-model="form.is_bookable" label="Bookable" />{{ form.is_bookable ? 'Taking bookings' : 'Hidden from booking' }}</div>
          </UiFormField>
        </div>

        <UiFormField v-if="form.entry_rule === 'rooms'" label="Rooms" :hint="`Visitors may enter each room once. ${form.rooms.length} room(s).`" :error="errors.rooms ?? Object.entries(errors).find(([k]) => k.startsWith('rooms.'))?.[1]">
          <div class="space-y-2">
            <div v-for="(_, i) in form.rooms" :key="i" class="flex items-center gap-2">
              <span class="w-16 shrink-0 text-[12px] text-muted">Room {{ i + 1 }}</span>
              <UiInput v-model="form.rooms[i]" class="flex-1" placeholder="Room name" />
              <UiButton variant="ghost" size="sm" icon="lucide:x" :aria-label="`Remove room ${i + 1}`" :disabled="form.rooms.length <= 1" @click="form.rooms.splice(i, 1)" />
            </div>
            <UiButton variant="secondary" size="sm" icon="lucide:plus" :disabled="form.rooms.length >= 20" @click="form.rooms.push('')">Add room</UiButton>
          </div>
        </UiFormField>

        <UiFormField label="Highlights" hint="The &quot;Inside&quot; list on What to see" :error="Object.entries(errors).find(([k]) => k.startsWith('highlights'))?.[1]">
          <div class="space-y-2">
            <div v-for="(_, i) in form.highlights" :key="i" class="flex gap-2">
              <UiInput v-model="form.highlights[i]" class="flex-1" placeholder="What visitors will see" />
              <UiButton variant="ghost" size="sm" icon="lucide:x" aria-label="Remove highlight" @click="form.highlights.splice(i, 1)" />
            </div>
            <UiButton variant="secondary" size="sm" icon="lucide:plus" :disabled="form.highlights.length >= 12" @click="form.highlights.push('')">Add highlight</UiButton>
          </div>
        </UiFormField>

        <UiFormField label="Prices per visitor (₹)" :error="Object.entries(errors).find(([k]) => k.startsWith('prices'))?.[1]">
          <div class="overflow-hidden rounded-xl ring-1 ring-line">
            <table class="w-full table-fixed text-[13px]">
              <thead class="bg-bg/70"><tr class="label-caps [&>th]:px-3 [&>th]:py-2"><th class="w-32 text-left">Rate</th><th v-for="c in categories" :key="c">{{ categoryLabel(c) }}</th></tr></thead>
              <tbody class="divide-y divide-line">
                <tr v-for="n in nationalities" :key="n">
                  <td class="px-3 py-2 font-medium">{{ nationalityLabel(n) }}</td>
                  <td v-for="c in categories" :key="c" class="px-2 py-1.5">
                    <UiInput v-model.number="form.prices[n][c]" type="number" min="0" mono class="[&_input]:text-right" :aria-label="`${nationalityLabel(n)} ${c}`" />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </UiFormField>
      </form>
      <template #footer>
        <UiButton variant="secondary" @click="open = false">Cancel</UiButton>
        <UiButton type="submit" form="venue-form" icon="lucide:check" :loading="saving">{{ editing ? 'Save venue' : 'Add venue' }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
