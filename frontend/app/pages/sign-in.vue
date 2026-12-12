<script setup lang="ts">
import type { Country, DataResponse } from '~/types/api'

definePageMeta({ middleware: 'guest' })
useSeoMeta({ title: 'Sign in', robots: 'noindex' })

const route = useRoute()
const auth = useVisitorAuth()
const toast = useToast()
const config = useRuntimeConfig()

const step = ref<'number' | 'code'>('number')
const countryCode = ref('+91')
const mobile = ref('')
const e164 = ref('')
const code = ref('')
const devCode = ref<string | null>(null)
const sending = ref(false)
const verifying = ref(false)
const numberError = ref<string | null>(null)
const codeError = ref<string | null>(null)
const resendIn = ref(0)
let timer: ReturnType<typeof setInterval> | null = null

const { data: countries } = await useAsyncData('countries', () => useApi()<DataResponse<Country[]>>('/geo/countries'), { transform: r => r.data })
const dialOptions = computed(() => {
  const seen = new Set<string>()
  return (countries.value ?? []).filter(c => c.dial_code && !seen.has(c.dial_code) && seen.add(c.dial_code))
    .map(c => ({ value: c.dial_code!, label: `${c.dial_code} · ${c.iso2}`, hint: c.name }))
})

const validNumber = computed(() => countryCode.value === '+91' ? /^[6-9]\d{9}$/.test(mobile.value.replace(/\D/g, '')) : /^\d{6,14}$/.test(mobile.value.replace(/\D/g, '')))
const redirectTo = computed(() => typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') && !route.query.redirect.startsWith('/sign-in') ? route.query.redirect : '/book')

function startCountdown(seconds: number) {
  resendIn.value = seconds
  if (timer) clearInterval(timer)
  timer = setInterval(() => {
    resendIn.value = Math.max(0, resendIn.value - 1)
    if (!resendIn.value && timer) clearInterval(timer)
  }, 1000)
}
onBeforeUnmount(() => { if (timer) clearInterval(timer) })

async function sendCode() {
  numberError.value = null
  if (!validNumber.value) {
    numberError.value = 'Enter a valid mobile number.'
    return
  }
  sending.value = true
  try {
    const { data } = await auth.requestCode(countryCode.value, mobile.value)
    e164.value = data.mobile
    devCode.value = data.dev_code ?? null
    code.value = ''
    codeError.value = null
    step.value = 'code'
    startCountdown(data.resend_in)
    toast.success('Verification code sent')
  }
  catch (error) {
    const body = toApiError(error)
    if (body.code === 'OTP_COOLDOWN' && e164.value) {
      step.value = 'code'
      startCountdown(Number(body.resend_in) || 30)
    }
    numberError.value = body.errors?.mobile?.[0] ?? body.message
  }
  finally {
    sending.value = false
  }
}

async function verify() {
  if (code.value.length !== 6 || verifying.value) return
  verifying.value = true
  codeError.value = null
  try {
    const data = await auth.verifyCode(e164.value, code.value)
    toast.success(data.is_new || !data.visitor.first_name ? 'Mobile verified' : `Welcome back, ${data.visitor.first_name}`)
    await navigateTo(redirectTo.value, { replace: true })
  }
  catch (error) {
    codeError.value = toApiError(error).message
    code.value = ''
  }
  finally {
    verifying.value = false
  }
}

const displayNumber = computed(() => `${countryCode.value} ${mobile.value.replace(/\D/g, '')}`)
</script>

<template>
  <div class="container-wide grid min-h-[calc(100dvh-4rem)] items-center gap-10 py-12 md:grid-cols-2">
    <AuthPromoPanel />

    <div class="card mx-auto w-full max-w-sm p-6 sm:p-7">
      <template v-if="step === 'number'">
        <UiIconTile icon="lucide:phone" tone="gold" size="lg" class="mx-auto" />
        <h1 class="mt-4 text-center font-display text-2xl font-bold">Sign in to book</h1>
        <p class="mt-1 text-center text-[13px] text-muted">We will text you a one-time code to verify your number.</p>

        <form class="mt-6 space-y-4" @submit.prevent="sendCode">
          <UiFormField label="Mobile number" required :error="numberError">
            <div class="flex gap-2">
              <UiSelect v-model="countryCode" :options="dialOptions" searchable class="w-28 shrink-0" search-placeholder="Country" />
              <UiInput v-model="mobile" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="98765 43210" :error="!!numberError" class="flex-1" autofocus />
            </div>
          </UiFormField>
          <UiButton type="submit" block size="lg" :loading="sending" :disabled="!validNumber" icon-right="lucide:arrow-right">Send verification code</UiButton>
          <p class="text-center text-[11px] text-muted">By continuing you agree that your number may be used to deliver ticket confirmations.</p>
        </form>
      </template>

      <template v-else>
        <UiIconTile icon="lucide:lock" tone="gold" size="lg" class="mx-auto" />
        <h1 class="mt-4 text-center font-display text-2xl font-bold">Enter your code</h1>
        <p class="mt-1 text-center text-[13px] text-muted">Sent to {{ displayNumber }}</p>

        <UiCallout v-if="devCode" tone="info" title="Development mode" class="mt-5">
          SMS delivery is not configured, so here is your code: <strong class="font-mono tracking-wider">{{ devCode }}</strong>
        </UiCallout>

        <form class="mt-5 space-y-4" @submit.prevent="verify">
          <AuthOtpInput v-model="code" :error="!!codeError" :disabled="verifying" @complete="verify" />
          <p v-if="codeError" class="text-center text-xs text-danger" role="alert">{{ codeError }}</p>
          <UiButton type="submit" block size="lg" :loading="verifying" :disabled="code.length !== 6" icon-right="lucide:arrow-right">Verify and continue</UiButton>
          <div class="flex items-center justify-between text-[13px]">
            <button type="button" class="inline-flex items-center gap-1 font-medium text-ink hover:text-primary-hover" @click="step = 'number'">
              <Icon name="lucide:arrow-left" class="size-3.5" /> Change number
            </button>
            <button v-if="!resendIn" type="button" class="font-medium text-primary-hover hover:underline" :disabled="sending" @click="sendCode">Resend code</button>
            <span v-else class="text-muted">Resend in 00:{{ String(resendIn).padStart(2, '0') }}</span>
          </div>
        </form>
      </template>

      <div class="mt-6 border-t border-line pt-4 text-center">
        <NuxtLink to="/staff-login" class="inline-flex items-center gap-1.5 rounded-full bg-bg px-3 py-1 text-[11px] text-muted ring-1 ring-line hover:text-ink">
          <Icon name="lucide:shield" class="size-3" /> Museum staff? <span class="font-semibold text-primary-hover">Sign in here</span>
        </NuxtLink>
      </div>
      <p v-if="config.public.showDemoAccounts" class="sr-only">Development build</p>
    </div>
  </div>
</template>
