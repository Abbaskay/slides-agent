<template>
  <div class="auth-callback">
    <div class="ac-spinner"></div>
    <p>Completing sign in...</p>
  </div>
</template>

<script>
import { authState } from '../store/auth.js'

export default {
  name: 'AuthCallbackView',
  mounted() {
    const token = this.$route.query.token
    if (token) {
      try {
        const payload = JSON.parse(atob(token.split('.')[1]))
        authState.login(token, {
          id: payload.sub,
          name: payload.name || 'User',
          email: payload.email || '',
        })
      } catch {
        authState.login(token, { name: 'User', email: '' })
      }
    }
    const redirect = this.$route.query.redirect || '/app'
    // Only allow safe relative paths (starts with /, not // to prevent protocol-relative redirects)
    const safe = typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
    window.location.href = safe ? redirect : '/app'
  },
}
</script>

<style scoped>
.auth-callback { height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; background: var(--bg); color: var(--text-muted); font-size: 14px; }
.ac-spinner { width: 24px; height: 24px; border: 2px solid var(--border); border-top-color: var(--accent); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
