<script setup lang="ts">
import type { DataResponse, Gate, StaffRole, StaffUser, VenueSlug } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['superadmin'] })
useSeoMeta({ title: 'Staff', robots: 'noindex' })

const api = useApi()
const toast = useToast()
const { ask } = useConfirm()
const { errors, fromError, clear } = useFormErrors()

const { data: staff, refresh } = await useAsyncData('admin-staff', () => api<DataResponse<StaffUser[]>>('/admin/staff'), { transform: r => r.data, server: false })

const roleOptions: { value: StaffRole, label: string }[] = [
  { value: 'scanner', label: 'Scanner' },
  { value: 'admin', label: 'Admin' },
  { value: 'superadmin', label: 'Super admin' },
]
const catalog = useVenueCatalog()
const gateVenues = computed(() => catalog.bookable.map(v => ({ value: v.slug, label: v.short_name || v.name })))
const { data: gates } = await useAsyncData('admin-gates', () => api<DataResponse<Gate[]>>('/admin/gates'), { transform: r => r.data, server: false })
const gateOptions = computed(() => [{ value: 0, label: 'No gate' }, ...(gates.value ?? []).map(g => ({ value: g.id, label: `${g.code} · ${g.name}` }))])

const formOpen = ref(false)
const editing = ref<StaffUser | null>(null)
const saving = ref(false)
const showPassword = ref(false)
const form = reactive({ name: '', email: '', password: '', role: 'scanner' as StaffRole, venues: [] as VenueSlug[], gate_id: 0 })

function openForm(user?: StaffUser) {
  clear()
  editing.value = user ?? null
  Object.assign(form, user
    ? { name: user.name, email: user.email, password: '', role: user.role, venues: [...user.venues], gate_id: user.gate_id ?? 0 }
    : { name: '', email: '', password: '', role: 'scanner', venues: [], gate_id: 0 })
  formOpen.value = true
}

async function save() {
  saving.value = true
  clear()
  try {
    const body = { ...form, password: form.password || undefined, gate_id: form.gate_id || null }
    if (editing.value) {
      await api(`/admin/staff/${editing.value.id}`, { method: 'PATCH', body })
      toast.success('Staff account updated')
    }
    else {
      await api('/admin/staff', { method: 'POST', body })
      toast.success('Staff account created')
    }
    formOpen.value = false
    await refresh()
  }
  catch (e) {
    const message = fromError(e)
    if (message) toast.error('Could not save', message)
  }
  finally {
    saving.value = false
  }
}

async function toggleActive(user: StaffUser, active: boolean) {
  try {
    await api(`/admin/staff/${user.id}`, { method: 'PATCH', body: { is_active: active } })
    toast.success(active ? 'Account activated' : 'Account deactivated')
  }
  catch (e) {
    toast.error('Could not update', toApiError(e).message)
  }
  await refresh()
}

async function remove(user: StaffUser) {
  const ok = await ask({
    title: 'Remove this staff account?',
    message: `${user.name} (${user.email}) will lose access immediately. Their past scan records are kept.`,
    confirmLabel: 'Remove account',
    danger: true,
  })
  if (!ok) return
  try {
    await api(`/admin/staff/${user.id}`, { method: 'DELETE' })
    toast.success('Staff account removed')
    await refresh()
  }
  catch (e) {
    toast.error('Could not remove', toApiError(e).message)
  }
}

function toggleVenue(slug: VenueSlug) {
  form.venues = form.venues.includes(slug) ? form.venues.filter(v => v !== slug) : [...form.venues, slug]
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-bold">Staff accounts</h2>
        <p class="text-[13px] text-muted">Scanners operate the gates; admins see the data; super admins control pricing and settings.</p>
      </div>
      <UiButton icon="lucide:plus" @click="openForm()">Add staff</UiButton>
    </div>

    <UiLoadingState v-if="!staff" />
    <div v-else class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article v-for="user in staff" :key="user.id" class="card flex flex-col p-4" :class="{ 'opacity-70': !user.is_active }">
        <div class="flex items-start gap-3">
          <UiAvatar :initials="user.initials" :tone="user.role === 'superadmin' ? 'gold' : 'dark'" size="lg" />
          <div class="min-w-0 flex-1">
            <p class="truncate font-semibold">{{ user.name }}</p>
            <p class="truncate text-[12px] text-muted">{{ user.email }}</p>
            <div class="mt-1.5 flex flex-wrap gap-1">
              <UiPill :tone="user.role === 'superadmin' ? 'gold' : 'neutral'" size="xs" icon="lucide:shield">{{ user.role }}</UiPill>
              <UiPill v-if="user.is_self" tone="green" size="xs">You</UiPill>
              <UiPill v-if="!user.is_active" tone="red" size="xs">Deactivated</UiPill>
            </div>
          </div>
        </div>
        <div class="mt-3 rounded-xl bg-cream/70 p-3 ring-1 ring-line">
          <p class="label-caps">Gate access</p>
          <div class="mt-1.5 flex flex-wrap gap-1">
            <UiVenueChip v-for="v in user.venues" :key="v" :slug="v" />
            <span v-if="!user.venues.length" class="text-[12px]">All venues</span>
          </div>
        </div>
        <p class="mt-2 text-[11px] text-muted">{{ user.last_login_at ? `Last signed in ${formatDateTime(user.last_login_at)}` : 'Never signed in' }}</p>
        <div v-if="!user.is_self" class="mt-3 flex items-center gap-2 border-t border-line pt-3">
          <UiToggle :model-value="user.is_active" label="Active" @update:model-value="toggleActive(user, $event)" />
          <span class="text-[12px] font-medium">Active</span>
          <button type="button" class="ml-auto rounded-md p-1.5 text-muted hover:bg-black/5 hover:text-ink" aria-label="Edit" @click="openForm(user)"><Icon name="lucide:pencil" class="size-4" /></button>
          <button type="button" class="rounded-md p-1.5 text-muted hover:bg-danger-soft hover:text-danger" aria-label="Remove" @click="remove(user)"><Icon name="lucide:trash-2" class="size-4" /></button>
        </div>
      </article>
    </div>

    <UiModal v-model:open="formOpen" :title="editing ? 'Edit staff account' : 'New staff account'" subtitle="They sign in with e-mail and password at /staff-login.">
      <form id="staff-form" class="space-y-4" @submit.prevent="save">
        <UiFormField label="Full name" required :error="errors.name">
          <UiInput v-model="form.name" icon="lucide:user" :error="!!errors.name" autofocus />
        </UiFormField>
        <UiFormField label="Work e-mail" required :error="errors.email">
          <UiInput v-model="form.email" type="email" icon="lucide:mail" :error="!!errors.email" />
        </UiFormField>
        <UiFormField label="Password" :required="!editing" :error="errors.password" :hint="editing ? 'Leave blank to keep the current password' : 'At least 6 characters'">
          <UiInput v-model="form.password" :type="showPassword ? 'text' : 'password'" icon="lucide:lock" autocomplete="new-password" :error="!!errors.password">
            <template #suffix>
              <button type="button" class="text-muted" :aria-label="showPassword ? 'Hide' : 'Show'" @click="showPassword = !showPassword"><Icon :name="showPassword ? 'lucide:eye-off' : 'lucide:eye'" class="size-4" /></button>
            </template>
          </UiInput>
        </UiFormField>
        <UiFormField label="Role" required :error="errors.role">
          <UiSelect v-model="form.role" :options="roleOptions" />
        </UiFormField>
        <UiFormField label="Gate" hint="Shown in the scanner header and recorded on every scan" :error="errors.gate_id">
          <UiSelect v-model="form.gate_id" :options="gateOptions" />
        </UiFormField>
        <UiFormField v-if="form.role === 'scanner'" label="Gate access" hint="Leave all unchecked to allow every venue" :error="errors.venues">
          <div class="space-y-2 rounded-xl bg-cream/60 p-3 ring-1 ring-line">
            <label v-for="v in gateVenues" :key="v.value" class="flex cursor-pointer items-center gap-2.5 text-sm">
              <input type="checkbox" class="size-4 accent-gold-500" :checked="form.venues.includes(v.value)" @change="toggleVenue(v.value)">
              {{ v.label }}
            </label>
          </div>
        </UiFormField>
      </form>
      <template #footer>
        <UiButton variant="secondary" @click="formOpen = false">Cancel</UiButton>
        <UiButton type="submit" form="staff-form" icon="lucide:check" :loading="saving">{{ editing ? 'Save changes' : 'Create account' }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
