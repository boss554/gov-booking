// @ts-check
import withNuxt from './.nuxt/eslint.config.mjs'

export default withNuxt({
  rules: {
    // Optional TypeScript props are intentionally undefined by default.
    'vue/require-default-prop': 'off',
  },
})
