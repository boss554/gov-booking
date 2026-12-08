<script setup lang="ts">
/** Public site header: transparent over the home hero, solid once scrolled. */
const props = defineProps<{ overHero?: boolean }>()

const route = useRoute()
const auth = useVisitorAuth()
const { y } = useWindowScroll()
const menuOpen = ref(false)

const links = [
  { to: '/', label: 'Home' },
  { to: '/what-to-see', label: 'What to see' },
  { to: '/tickets-prices', label: 'Tickets & prices' },
  { to: '/plan-your-visit', label: 'Plan your visit' },
]

const solid = computed(() => !props.overHero || y.value > 40 || menuOpen.value)
watch(() => route.fullPath, () => (menuOpen.value = false))

async function signOut() {
  await auth.logout()
  useToast().info('Signed out')
  await navigateTo('/')
}
</script>

<template>
  <header
    class="no-print sticky top-0 z-40 transition-colors duration-300"
    :class="solid ? 'border-b border-line/70 bg-cream/90 backdrop-blur-md' : 'bg-transparent'"
  >
    <div class="container-wide flex h-16 items-center gap-5">
      <NuxtLink to="/" aria-label="Maritime Heritage Museum home">
        <SiteLogo :light="!solid" />
      </NuxtLink>

      <nav class="hidden items-center gap-5 md:flex" aria-label="Main">
        <NuxtLink
          v-for="link in links" :key="link.to" :to="link.to"
          class="relative py-1 text-[13px] font-medium whitespace-nowrap transition after:absolute after:inset-x-0 after:-bottom-0.5 after:h-0.5 after:origin-left after:scale-x-0 after:rounded after:bg-gold-500 after:transition hover:after:scale-x-100"
          :class="[
            solid ? 'text-ink/80 hover:text-ink' : 'text-white/80 hover:text-white',
            route.path === link.to ? '!text-gold-500 after:scale-x-100' : '',
          ]"
        >
          {{ link.label }}
        </NuxtLink>
      </nav>

      <div class="ml-auto flex items-center gap-2">
        <ClientOnly>
          <div class="hidden items-center gap-2 sm:flex">
            <template v-if="auth.signedIn">
              <NuxtLink
                to="/my-tickets"
                class="inline-flex items-center gap-2 rounded-full border border-line bg-white py-1 pr-3.5 pl-1 text-[13px] font-semibold whitespace-nowrap text-ink shadow-sm transition hover:border-gold-500/40"
              >
                <UiAvatar :initials="auth.visitor?.initials ?? 'V'" tone="gold" size="sm" />
                {{ auth.displayName ?? 'My tickets' }}
              </NuxtLink>
              <button
                type="button" class="inline-flex rounded-lg p-2 transition"
                :class="solid ? 'text-muted hover:bg-black/5' : 'text-white/70 hover:bg-white/10'"
                aria-label="Sign out" title="Sign out" @click="signOut"
              >
                <Icon name="lucide:log-out" class="size-4" />
              </button>
            </template>
            <UiButton v-else to="/sign-in" :variant="solid ? 'secondary' : 'outline-light'" size="sm" icon="lucide:user">
              Sign in
            </UiButton>
          </div>
        </ClientOnly>
        <UiButton to="/book" size="sm" icon-right="lucide:arrow-right">Book tickets</UiButton>
        <button
          type="button" class="rounded-lg p-2 md:hidden" :class="solid ? 'text-ink' : 'text-white'"
          :aria-expanded="menuOpen" aria-label="Menu" @click="menuOpen = !menuOpen"
        >
          <Icon :name="menuOpen ? 'lucide:x' : 'lucide:menu'" class="size-5" />
        </button>
      </div>
    </div>

    <Transition name="pop">
      <nav v-if="menuOpen" class="border-t border-line bg-cream px-4 pb-4 md:hidden" aria-label="Mobile">
        <NuxtLink
          v-for="link in links" :key="link.to" :to="link.to"
          class="block border-b border-line/60 py-3 text-sm font-medium"
          :class="route.path === link.to ? 'text-gold-600' : 'text-ink'"
        >
          {{ link.label }}
        </NuxtLink>
        <ClientOnly>
          <div class="mt-3 flex gap-2">
            <template v-if="auth.signedIn">
              <UiButton to="/my-tickets" variant="secondary" size="sm" icon="lucide:ticket" block>My tickets</UiButton>
              <UiButton variant="ghost" size="sm" icon="lucide:log-out" @click="signOut">Sign out</UiButton>
            </template>
            <UiButton v-else to="/sign-in" variant="secondary" size="sm" icon="lucide:user" block>Sign in</UiButton>
          </div>
        </ClientOnly>
      </nav>
    </Transition>
  </header>
</template>
