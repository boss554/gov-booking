<script setup lang="ts">
useSeoMeta({ title: 'Staff sign in', robots: 'noindex' })

const route = useRoute()
const staff = useStaffAuth()
const config = useRuntimeConfig()

const email = ref('')
const password = ref('')
const show = ref(false)
const loading = ref(false)
const error = ref<string | null>(null)

// Already signed in on this device: go straight to the console.
if (import.meta.client && staff.signedIn) {
  try {
    await staff.fetchMe()
    await navigateTo(staff.home)
  }
  catch { staff.token = null }
}

async function submit() {
  error.value = null
  loading.value = true
  try {
    const home = await staff.login(email.value.trim(), password.value)
    const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') && !route.query.redirect.startsWith('/staff-login') ? route.query.redirect : null
    await navigateTo(redirect && (redirect.startsWith(home) || staff.user?.role !== 'scanner') ? redirect : home, { replace: true })
  }
  catch (e) {
    error.value = toApiError(e).message
  }
  finally {
    loading.value = false
  }
}

const demo = [
  { email: 'super@museum.local', password: 'Super@123' },
  { email: 'scanner@museum.local', password: 'Scan@123' },
]
</script>

<template>
  <div class="flex min-h-[calc(100dvh-4rem)] items-center justify-center px-4 py-12">
    <div class="card w-full max-w-sm p-6 sm:p-7">
      <SiteLogo compact class="mx-auto flex w-fit" />
      <h1 class="mt-4 text-center font-display text-2xl font-bold">Staff sign in</h1>
      <p class="mt-1 text-center text-[13px] text-muted">Gate scanners, admins and super admins.</p>

      <UiCallout v-if="error" tone="error" class="mt-5">
        {{ error }}
        <template #action>
          <button type="button" aria-label="Dismiss" @click="error = null"><Icon name="lucide:x" class="size-4" /></button>
        </template>
      </UiCallout>

      <form class="mt-5 space-y-4" @submit.prevent="submit">
        <UiFormField label="Work e-mail" required>
          <UiInput v-model="email" type="email" icon="lucide:mail" placeholder="you@museum.local" autocomplete="username" required autofocus />
        </UiFormField>
        <UiFormField label="Password" required>
          <UiInput v-model="password" :type="show ? 'text' : 'password'" icon="lucide:lock" placeholder="••••••••" autocomplete="current-password" required>
            <template #suffix>
              <button type="button" class="text-muted hover:text-ink" :aria-label="show ? 'Hide password' : 'Show password'" @click="show = !show">
                <Icon :name="show ? 'lucide:eye-off' : 'lucide:eye'" class="size-4" />
              </button>
            </template>
          </UiInput>
        </UiFormField>
        <UiButton type="submit" block size="lg" :loading="loading" :disabled="!email || !password" icon-right="lucide:log-in">Sign in</UiButton>
      </form>

      <div v-if="config.public.showDemoAccounts" class="mt-5 rounded-xl border border-dashed border-line bg-bg/60 p-3">
        <p class="label-caps flex items-center gap-1.5"><Icon name="lucide:key-round" class="size-3" /> Demo accounts</p>
        <button
          v-for="account in demo" :key="account.email" type="button"
          class="mt-1.5 flex w-full justify-between font-mono text-[11px] text-muted hover:text-ink"
          @click="email = account.email; password = account.password"
        >
          <span>{{ account.email }}</span><span>{{ account.password }}</span>
        </button>
      </div>

      <p class="mt-5 text-center text-[13px] text-muted">
        Visiting the museum? <NuxtLink to="/sign-in" class="font-semibold text-primary-hover hover:underline">Visitor sign in</NuxtLink>
      </p>
    </div>
  </div>
</template>
