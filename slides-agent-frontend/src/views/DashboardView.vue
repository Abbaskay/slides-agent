<template>
  <div class="dashboard-page">
    <header class="dashboard-header">
      <router-link :to="{ name: 'App' }">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back
      </router-link>
      <div class="dashboard-logo">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
        <span>SlidesAgent</span>
      </div>
    </header>
    <main class="dashboard-main">
      <h1>My Presentations</h1>
      <p class="dashboard-sub" v-if="!presentations.length">You haven't created any presentations yet.</p>
      <div class="dashboard-grid" v-if="presentations.length">
        <div v-for="p in presentations" :key="p.id" class="d-card" @click="openPresentation(p)">
          <button class="d-card-delete" @click.stop="deletePresentation(p)" title="Delete presentation">✕</button>
          <div class="d-card-thumb" :style="{ background: p.themeBg || 'linear-gradient(135deg, #1a1a2e, #16213e)' }">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.3)" stroke-width="1.5" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
            <span class="d-card-count">{{ p.slideCount || 0 }} slides</span>
          </div>
          <div class="d-card-info">
            <div class="d-card-title">{{ p.title }}</div>
            <div class="d-card-date">{{ p.date }}</div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
export default {
  name: 'DashboardView',
  data() {
    return {
      presentations: [],
    }
  },
  mounted() {
    try {
      const saved = localStorage.getItem('slidesagent_presentations')
      if (saved) this.presentations = JSON.parse(saved)
    } catch {}
  },
  methods: {
    openPresentation(p) {
      this.$router.push(`/app?presentation=${p.id}`)
    },
    deletePresentation(p) {
      if (!confirm(`Delete "${p.title}"?`)) return
      this.presentations = this.presentations.filter(x => x.id !== p.id)
      localStorage.setItem('slidesagent_presentations', JSON.stringify(this.presentations))
    },
  },
}
</script>

<style scoped>
.dashboard-page { min-height: 100vh; display: flex; flex-direction: column; }
.dashboard-header { display: flex; align-items: center; gap: 12px; padding: 16px 32px; border-bottom: 1px solid var(--border); }
.dashboard-header a { display: flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 13px; }
.dashboard-header a:hover { color: var(--accent); }
.dashboard-logo { display: flex; align-items: center; gap: 8px; font-family: var(--font-display); font-weight: 700; font-size: 15px; margin-left: auto; }
.dashboard-main { flex: 1; max-width: 900px; margin: 0 auto; padding: 32px 24px; width: 100%; }
.dashboard-main h1 { font-family: var(--font-display); font-size: 24px; font-weight: 700; margin-bottom: 6px; }
.dashboard-sub { color: var(--text-muted); font-size: 14px; }
.dashboard-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; margin-top: 20px; }
.d-card { cursor: pointer; border-radius: var(--radius); overflow: hidden; background: var(--card); border: 1px solid var(--border); transition: all 0.2s; position: relative; }
.d-card-delete { position: absolute; top: 6px; right: 6px; width: 24px; height: 24px; border-radius: 50%; border: none; background: rgba(0,0,0,0.4); color: #fff; font-size: 11px; cursor: pointer; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.15s; z-index: 2; line-height: 1; }
.d-card:hover .d-card-delete { opacity: 1; }
.d-card-delete:hover { background: rgba(255,69,58,0.85); }
.d-card:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(167,139,250,0.12); }
.d-card-thumb { height: 120px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; position: relative; }
.d-card-count { font-size: 11px; color: rgba(255,255,255,0.5); font-weight: 500; }
.d-card-info { padding: 12px; }
.d-card-title { font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 2px; }
.d-card-date { font-size: 11px; color: var(--text-dim); }
</style>
