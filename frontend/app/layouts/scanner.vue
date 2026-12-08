<script setup lang="ts">
await useAsyncData('venue-catalog', () => useVenueCatalog().load())
const staff = useStaffAuth()
const online = useOnline()

async function signOut() {
  await staff.logout()
  await navigateTo('/staff-login')
}
</script>

<template>
  <div class="min-h-dvh bg-[#0b1020] text-white">
    <header class="border-b border-white/10 bg-secondary-950">
      <div class="mx-auto flex h-14 max-w-5xl items-center gap-3 px-4">
        <SiteLogo compact tile="gold" />
        <div class="leading-tight">
          <p class="text-sm font-semibold">Gate scanner</p>
          <p class="text-[11px] text-white/50">
            {{ staff.user?.gate ? `${staff.user.gate.code} · ${staff.user.gate.name}` : staff.user?.name }}
          </p>
        </div>
        <div class="ml-auto flex items-center gap-2">
          <span
            class="flex size-8 items-center justify-center rounded-lg ring-1"
            :class="online ? 'text-white/70 ring-white/10' : 'bg-danger/20 text-danger ring-danger/40'"
            :title="online ? 'Online' : 'Offline'"
          >
            <Icon :name="online ? 'lucide:wifi' : 'lucide:wifi-off'" class="size-4" />
          </span>
          <UiPill tone="gold" icon="lucide:shield" class="capitalize">{{ staff.user?.role ?? 'scanner' }}</UiPill>
          <button type="button" class="flex size-8 items-center justify-center rounded-lg text-white/70 ring-1 ring-white/10 hover:bg-white/5" aria-label="Sign out" @click="signOut">
            <Icon name="lucide:log-out" class="size-4" />
          </button>
        </div>
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-5">
      <slot />
    </main>
  </div>
</template>
