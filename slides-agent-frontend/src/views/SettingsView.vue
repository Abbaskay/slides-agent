<template>
  <div class="settings-page">
    <header class="settings-header">
      <router-link :to="{ name: 'App' }">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back
      </router-link>
      <div class="settings-logo">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
        <span>SlidesAgent</span>
      </div>
    </header>
    <main class="settings-main">
      <div class="settings-tabs">
        <button :class="{ active: tab === 'profile' }" @click="tab = 'profile'">Profile</button>
        <button :class="{ active: tab === 'billing' }" @click="tab = 'billing'">Billing & Plan</button>
      </div>

      <div v-if="tab === 'profile'" class="settings-card">
        <h2>Profile</h2>
        <div class="sf-field">
          <label>Name</label>
          <input v-model="profileName" placeholder="Your name" />
        </div>
        <div class="sf-field">
          <label>Email</label>
          <input :value="authState.user?.email" disabled placeholder="your@email.com" />
        </div>
        <button class="sf-save" @click="saveProfile">Save</button>
      </div>

      <div v-if="tab === 'billing'" class="settings-card">
        <h2>Plan & Usage</h2>
        <div class="su-card">
          <div class="su-plan"><span>Current Plan</span><strong>{{ authState.plan }}</strong></div>
          <div class="su-bar-wrap">
            <div class="su-label">Presentations this month</div>
            <div class="su-bar"><div class="su-fill" :style="{ width: usagePercent + '%' }"></div></div>
            <div class="su-count">{{ authState.usage.generated }} / {{ authState.usageLimit.generated }}</div>
          </div>
          <router-link :to="{ name: 'Pricing' }" class="su-upgrade">View Plans →</router-link>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import { authState } from '../store/auth.js'

export default {
  name: 'SettingsView',
  data() {
    return { tab: 'profile', profileName: authState.user?.name || '' }
  },
  computed: {
    authState() { return authState },
    usagePercent() { return Math.min((authState.usage.generated / authState.usageLimit.generated) * 100, 100) },
  },
  mounted() {
    if (this.$route.query.upgrade) this.tab = 'billing'
  },
  methods: {
    saveProfile() {
      if (authState.user) authState.user.name = this.profileName
      authState.persist()
    },
  },
}
</script>

<style scoped>
.settings-page { min-height: 100vh; display: flex; flex-direction: column; }
.settings-header { display: flex; align-items: center; gap: 12px; padding: 16px 32px; border-bottom: 1px solid var(--border); }
.settings-header a { display: flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 13px; }
.settings-header a:hover { color: var(--accent); }
.settings-logo { display: flex; align-items: center; gap: 8px; font-family: var(--font-display); font-weight: 700; font-size: 15px; margin-left: auto; }
.settings-main { flex: 1; max-width: 520px; margin: 0 auto; padding: 32px 24px; width: 100%; }
.settings-tabs { display: flex; gap: 4px; margin-bottom: 24px; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 3px; }
.settings-tabs button { flex: 1; padding: 8px 16px; border: none; border-radius: 7px; background: none; color: var(--text-muted); font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.15s; font-family: var(--font); }
.settings-tabs button.active { background: var(--elevated); color: var(--text); }
.settings-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
.settings-card h2 { font-size: 16px; font-weight: 700; margin-bottom: 16px; }
.sf-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
.sf-field label { font-size: 12px; font-weight: 600; color: var(--text-muted); }
.sf-field input { padding: 10px 12px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--surface); color: var(--text); font-size: 14px; outline: none; font-family: var(--font); transition: border-color 0.2s; }
.sf-field input:focus { border-color: var(--accent); }
.sf-field input:disabled { opacity: 0.5; cursor: not-allowed; }
.sf-save { padding: 9px 20px; border-radius: var(--radius-sm); border: none; background: var(--accent); color: #fff; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; font-family: var(--font); }
.sf-save:hover { background: var(--accent-hover); }
.su-card { display: flex; flex-direction: column; gap: 16px; }
.su-plan { display: flex; justify-content: space-between; align-items: center; font-size: 14px; }
.su-plan strong { text-transform: capitalize; color: var(--accent); }
.su-bar-wrap { }
.su-label { font-size: 12px; color: var(--text-muted); margin-bottom: 6px; }
.su-bar { height: 6px; background: rgba(255,255,255,0.06); border-radius: 999px; overflow: hidden; margin-bottom: 4px; }
.su-fill { height: 100%; border-radius: 999px; background: var(--accent); transition: width 0.3s; }
.su-count { font-size: 11px; color: var(--text-dim); }
.su-upgrade { display: inline-block; font-size: 13px; color: var(--accent); text-decoration: none; font-weight: 600; }
.su-upgrade:hover { text-decoration: underline; }
</style>
