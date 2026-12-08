// PM2 process file for the Nuxt server: pm2 start deploy/ecosystem.config.cjs
module.exports = {
  apps: [{
    name: 'museum-frontend',
    cwd: '/var/www/museum/frontend',
    script: '.output/server/index.mjs',
    instances: 1,
    env: {
      NODE_ENV: 'production',
      PORT: 3000,
      HOST: '127.0.0.1',
      NUXT_PUBLIC_API_BASE: 'https://api.example.com/api/v1',
      NUXT_API_BASE_SERVER: 'http://127.0.0.1:8080/api/v1',
      NUXT_PUBLIC_SITE_URL: 'https://example.com',
      NUXT_PUBLIC_SHOW_DEMO_ACCOUNTS: 'false',
    },
  }],
}
