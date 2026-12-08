<script setup lang="ts">
import type { DataResponse, ScanDecision, VenueSlug } from '~/types/api'

definePageMeta({ layout: 'scanner', middleware: 'staff', roles: ['scanner', 'admin', 'superadmin'] })
useSeoMeta({ title: 'Gate scanner', robots: 'noindex' })

type Direction = 'auto' | 'entry' | 'exit'
const staff = useStaffAuth()
const api = useApi()

const venues = computed(() => staff.user?.scan_venues ?? [])
const venue = ref<VenueSlug | null>(venues.value[0]?.slug ?? null)
const direction = ref<Direction>('auto')
const room = ref(1)
const code = ref('')
const busy = ref(false)
const error = ref<string | null>(null)
const decision = ref<ScanDecision | null>(null)
const session = ref<ScanDecision[]>([])
const input = ref<{ focus: () => void, el?: HTMLInputElement }>()

const current = computed(() => venues.value.find(v => v.slug === venue.value))
const inputEl = computed(() => input.value?.el ?? null)
useBarcodeCapture(inputEl)

watch(venue, () => { room.value = current.value?.rooms[0] ?? 1 })

async function verify() {
  const value = code.value.trim()
  if (!value || !venue.value || busy.value) return
  busy.value = true
  error.value = null
  try {
    const { data } = await api<DataResponse<ScanDecision>>('/staff/scans', {
      method: 'POST',
      body: { code: value, venue: venue.value, room: current.value?.entry_rule === 'rooms' ? room.value : null, direction: direction.value },
    })
    decision.value = data
    session.value = [data, ...session.value].slice(0, 50)
    code.value = ''
  }
  catch (e) {
    // Never assume a denial on a network problem: show a neutral "not checked" state.
    decision.value = null
    error.value = toApiError(e).message
  }
  finally {
    busy.value = false
    input.value?.focus()
  }
}

const directionOptions = [
  { value: 'auto' as const, label: 'Auto' },
  { value: 'entry' as const, label: 'Entry', icon: 'lucide:log-in' },
  { value: 'exit' as const, label: 'Exit', icon: 'lucide:log-out' },
]
onMounted(() => input.value?.focus())
</script>

<template>
  <div class="grid items-start gap-4 lg:grid-cols-[1fr_16rem]">
    <div class="space-y-4">
      <section class="flex flex-wrap gap-x-8 gap-y-4 rounded-2xl border border-white/10 bg-secondary-900 p-4">
        <div>
          <p class="mb-2 text-[10px] font-semibold tracking-[0.18em] text-white/50">VENUE</p>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="v in venues" :key="v.slug" type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[13px] font-medium ring-1 transition"
              :class="venue === v.slug ? 'bg-primary/15 text-primary-light ring-primary/60' : 'text-white/70 ring-white/10 hover:bg-white/5'"
              @click="venue = v.slug"
            >
              <Icon :name="venueStyle(v.slug).icon" class="size-3.5" />{{ venueStyle(v.slug).short }}
            </button>
          </div>
        </div>
        <div>
          <p class="mb-2 text-[10px] font-semibold tracking-[0.18em] text-white/50">DIRECTION</p>
          <UiSegmented v-model="direction" :options="directionOptions" dark size="sm" />
        </div>
        <div v-if="current?.entry_rule === 'rooms'" class="w-full">
          <p class="mb-2 text-[10px] font-semibold tracking-[0.18em] text-white/50">ROOM</p>
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="r in current.rooms" :key="r" type="button"
              class="size-9 rounded-lg text-sm font-semibold ring-1 transition"
              :class="room === r ? 'bg-linear-to-b from-[#d4a24c] to-primary-hover text-white ring-primary' : 'text-white/70 ring-white/10 hover:bg-white/5'"
              @click="room = r"
            >
              {{ r }}
            </button>
          </div>
          <p class="mt-2 flex items-center gap-1.5 text-[11px] text-white/40">
            <Icon name="lucide:info" class="size-3" /> Auto mode decides entry or exit from what the ticket has already done at this gate.
          </p>
        </div>
      </section>

      <UiCallout v-if="error" tone="error" title="Not checked — try again" class="!bg-danger/10 !text-white">
        {{ error }}
      </UiCallout>
      <ScannerResultCard v-else-if="decision" :decision="decision" />
      <section v-else class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-white/15 py-14 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-white/5 ring-1 ring-white/15">
          <Icon name="lucide:scan-barcode" class="size-6 text-white/70" />
        </span>
        <p class="mt-4 font-display text-lg font-bold">Ready to scan</p>
        <p class="text-[12px] text-white/50">
          {{ current?.entry_rule === 'rooms' ? `Room ${room} · ` : '' }}{{ direction === 'auto' ? 'auto entry/exit' : direction }}
        </p>
      </section>

      <form class="rounded-2xl border border-white/10 bg-secondary-900 p-4" @submit.prevent="verify">
        <label for="barcode" class="mb-2 block text-[10px] font-semibold tracking-[0.18em] text-white/50">BARCODE</label>
        <div class="flex gap-2">
          <UiInput
            id="barcode" ref="input" v-model="code" dark mono class="flex-1"
            placeholder="Scan a ticket or type the code…" autocomplete="off" autocapitalize="characters" spellcheck="false"
          />
          <UiButton type="submit" size="lg" icon="lucide:scan-line" :loading="busy" :disabled="!code.trim() || !venue">Verify</UiButton>
        </div>
        <p class="mt-2 flex items-center gap-1.5 text-[11px] text-white/40">
          <Icon name="lucide:wifi" class="size-3" /> Wireless readers work anywhere on this page — no need to click the field first.
        </p>
      </form>
    </div>

    <ScannerSessionLog :entries="session" @clear="session = []" />
  </div>
</template>
