import tailwindcss from '@tailwindcss/vite'

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },

  modules: ['@pinia/nuxt', '@nuxt/icon', '@nuxt/fonts', '@vueuse/nuxt', '@nuxt/eslint'],

  css: ['~/assets/css/main.css'],

  vite: {
    plugins: [tailwindcss()],
  },

  app: {
    pageTransition: { name: 'page', mode: 'out-in' },
    head: {
      htmlAttrs: { lang: 'en-IN' },
      titleTemplate: '%s · Maritime Heritage Museum',
      meta: [{ name: 'viewport', content: 'width=device-width, initial-scale=1' }],
    },
  },

  // Values come from .env (NUXT_API_BASE_SERVER, NUXT_PUBLIC_API_BASE, ...).
  runtimeConfig: {
    apiBaseServer: '',
    public: {
      apiBase: 'http://localhost:8000/api/v1',
      siteUrl: 'http://localhost:3000',
      showDemoAccounts: false,
    },
  },

  // Public pages are server-rendered (SEO, cached briefly); signed-in areas render in the browser.
  routeRules: {
    '/': { swr: 60 },
    '/what-to-see': { swr: 300 },
    '/tickets-prices': { swr: 60 },
    '/plan-your-visit': { swr: 300 },
    '/sign-in': { ssr: false },
    '/staff-login': { ssr: false },
    '/book': { ssr: false },
    '/bookings/**': { ssr: false },
    '/my-tickets/**': { ssr: false },
    '/scanner/**': { ssr: false },
    '/admin/**': { ssr: false },
  },

  fonts: {
    defaults: { weights: [400, 500, 600, 700] },
    families: [
      { name: 'Fraunces', provider: 'google', weights: [600, 700] },
      { name: 'Montserrat', provider: 'google', weights: [400, 500, 600, 700] },
      { name: 'JetBrains Mono', provider: 'google', weights: [400, 500, 600] },
    ],
  },

  icon: {
    serverBundle: { collections: ['lucide'] },
  },

  typescript: {
    strict: true,
  },

  eslint: {
    config: { stylistic: false },
  },
})
