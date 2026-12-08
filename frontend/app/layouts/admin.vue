<script setup lang="ts">
await useAsyncData('venue-catalog', () => useVenueCatalog().load())
const route = useRoute()
const staff = useStaffAuth()
const drawer = ref(false)

const items = [
  { to: '/admin', label: 'Overview', icon: 'lucide:layout-dashboard' },
  { to: '/admin/bookings', label: 'Bookings', icon: 'lucide:book-marked' },
  { to: '/admin/tickets', label: 'Tickets', icon: 'lucide:ticket' },
  { to: '/admin/scans', label: 'Scan log', icon: 'lucide:scan-line' },
  { to: '/admin/visitors', label: 'Visitors', icon: 'lucide:users' },
  { to: '/admin/pricing', label: 'Pricing', icon: 'lucide:indian-rupee', superadmin: true },
  { to: '/admin/venues', label: 'Venues', icon: 'lucide:landmark', superadmin: true },
  { to: '/admin/faqs', label: 'FAQs', icon: 'lucide:circle-help', superadmin: true },
  { to: '/admin/gates', label: 'Gates', icon: 'lucide:door-open', superadmin: true },
  { to: '/admin/staff', label: 'Staff', icon: 'lucide:shield-check', superadmin: true },
  { to: '/admin/settings', label: 'Settings', icon: 'lucide:settings', superadmin: true },
]

const visible = computed(() => items.filter(i => !i.superadmin || staff.hasRole('superadmin')))
const title = computed(() => items.find(i => i.to === route.path)?.label ?? 'Admin')
const isActive = (to: string) => (to === '/admin' ? route.path === '/admin' : route.path.startsWith(to))

watch(() => route.path, () => (drawer.value = false))

async function signOut() {
  await staff.logout()
  await navigateTo('/staff-login')
}
</script>

<template>
  <div class="min-h-dvh bg-bg lg:pl-44">
    <!-- Sidebar -->
    <div v-if="drawer" class="fixed inset-0 z-40 bg-secondary-950/40 lg:hidden" @click="drawer = false" />
    <aside
      class="fixed inset-y-0 left-0 z-50 flex w-44 flex-col bg-secondary-950 text-white/70 transition-transform lg:translate-x-0"
      :class="drawer ? 'translate-x-0' : '-translate-x-full'"
    >
      <NuxtLink to="/admin" class="flex h-16 items-center border-b border-white/10 px-3">
        <SiteLogo light tile="gold" small />
      </NuxtLink>
      <nav class="flex-1 space-y-0.5 overflow-y-auto p-3" aria-label="Admin">
        <NuxtLink
          v-for="item in visible" :key="item.to" :to="item.to"
          class="relative flex items-center gap-3 rounded-lg px-3 py-2 text-[13px] font-medium transition"
          :class="isActive(item.to) ? 'bg-white/8 text-white before:absolute before:inset-y-1.5 before:-left-3 before:w-1 before:rounded-r before:bg-primary' : 'hover:bg-white/5 hover:text-white'"
        >
          <Icon :name="item.icon" class="size-4" />
          <span class="flex-1">{{ item.label }}</span>
          <span v-if="item.superadmin" class="text-[10px] text-white/40" title="Super admin only">S</span>
        </NuxtLink>
      </nav>
      <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-2.5 rounded-lg px-2 py-2">
          <UiAvatar :initials="staff.user?.initials ?? 'S'" tone="gold" size="sm" />
          <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-semibold text-white">{{ staff.user?.name }}</p>
            <p class="truncate text-[11px] text-white/40">{{ staff.user?.email }}</p>
          </div>
          <button type="button" class="rounded p-1 text-white/50 hover:text-white" aria-label="Sign out" title="Sign out" @click="signOut">
            <Icon name="lucide:log-out" class="size-4" />
          </button>
        </div>
      </div>
    </aside>

    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-bg/90 px-4 backdrop-blur-md sm:px-6">
      <button type="button" class="-ml-1 rounded-lg p-2 lg:hidden" aria-label="Open menu" @click="drawer = true">
        <Icon name="lucide:menu" class="size-5" />
      </button>
      <h1 class="font-display text-lg font-bold">{{ title }}</h1>
      <div class="ml-auto flex items-center gap-2">
        <UiPill tone="gold" icon="lucide:shield">{{ staff.user?.role === 'superadmin' ? 'Super admin' : 'Admin' }}</UiPill>
        <NuxtLink to="/" class="flex size-9 items-center justify-center rounded-lg border border-line bg-white text-muted hover:text-ink" title="Public site" aria-label="Public site">
          <Icon name="lucide:house" class="size-4" />
        </NuxtLink>
      </div>
    </header>

    <main class="p-4 sm:p-6">
      <slot />
    </main>
  </div>
</template>
