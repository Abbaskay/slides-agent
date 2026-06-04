<template>
  <main class="lp-main">
    <div class="lp-hero">
      <div class="lp-badge">AI-Powered Presentation Studio</div>
      <h1>
        <span class="lh-line1">What <span class="lh-em">presentation</span></span>
        <span class="lh-line2">are you <span class="lh-accent">creating?</span></span>
      </h1>
      <p>Describe your topic and AI will generate a complete slide deck — with titles, bullet points, speaker notes, and visuals.</p>
    </div>

    <div class="lp-prompt-card">
      <div class="lp-prompt-inner">
        <textarea :value="modelValue" @input="onInput" placeholder="E.g. 'A pitch deck for a fintech startup transforming mobile payments in Southeast Asia'" rows="3" @keydown.enter.prevent="$emit('send')"></textarea>
        <button @click="$emit('send')" :disabled="!modelValue?.trim() || loading" class="lp-send-btn" title="Generate presentation">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        </button>
      </div>
      <div class="lp-options">
        <div class="lp-opt-group">
          <label>Mode</label>
          <div class="lp-opt-chips">
            <button v-for="m in modes" :key="m.key" :class="['lp-chip', { active: m.key === mode }]" @click="$emit('update:mode', m.key)">
              <component :is="m.icon" :size="12" :stroke-width="2" />
              {{ m.label }}
            </button>
          </div>
        </div>
        <div class="lp-opt-group">
          <label>Slide Count</label>
          <div class="lp-opt-chips">
            <button v-for="n in slideCounts" :key="n" :class="['lp-chip', { active: n === slideCount }]" @click="$emit('update:slideCount', n)">{{ n }}</button>
          </div>
        </div>
        <div class="lp-opt-group lp-theme-group">
          <label>Theme</label>
          <div class="lp-theme-chips">
            <button v-for="t in themes" :key="t.key" :class="['lp-theme-chip', { active: t.key === theme }]" @click="$emit('update:theme', t.key)" :title="t.label">
              <span class="ltc-preview" :style="{ background: t.preview }"></span>
              <span class="ltc-label">{{ t.label }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="lp-categories">
      <button v-for="cat in categories" :key="cat.key" :class="['lp-cat', { active: cat.key === activeCategory }]" @click="$emit('update:activeCategory', cat.key)">{{ cat.label }}</button>
    </div>

    <div class="lp-grid">
      <slot name="cards" />
    </div>

    <div class="lp-recent" v-if="presentations?.length">
      <div class="lp-r-head">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span>Recent presentations</span>
      </div>
      <div class="lp-r-grid">
        <div v-for="p in presentations" :key="p.id" class="lp-r-card" @click="$emit('open-presentation', p.id)">
          <div class="lp-r-card-top" :style="{ background: p.themeBg || 'linear-gradient(135deg, #1a2a3a, #1e3a5a)' }">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="1.5" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
            <span class="lp-r-count">{{ p.slideCount || 0 }} slides</span>
          </div>
          <button class="lp-r-del" @click.stop="$emit('delete-presentation', p.id)" title="Delete presentation">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
          </button>
          <div class="lp-r-card-body">
            <div class="lp-r-name">{{ p.title || 'Untitled' }}</div>
            <div class="lp-r-date">{{ p.date || '' }}</div>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script>
const slideCounts = [5, 8, 10, 12, 15, 20]
const modes = [
  { key: 'professional', label: 'Professional', icon: 'Briefcase' },
  { key: 'creative', label: 'Creative', icon: 'Sparkles' },
  { key: 'academic', label: 'Academic', icon: 'GraduationCap' },
]
const themes = [
  { key: 'powerpoint-dark', label: 'PowerPoint Dark', preview: 'linear-gradient(135deg, #2B2B30, #D04423)' },
  { key: 'corporate-blue', label: 'Corporate Blue', preview: 'linear-gradient(135deg, #0071E3, #40B4FF)' },
  { key: 'minimal-white', label: 'Minimal White', preview: 'linear-gradient(135deg, #F5F5F7, #FFFFFF)' },
  { key: 'startup-dark', label: 'Startup Dark', preview: 'linear-gradient(135deg, #1D1D1F, #2D2D2F)' },
  { key: 'elegant-black', label: 'Elegant Black', preview: 'linear-gradient(135deg, #000000, #333333)' },
  { key: 'academic-clean', label: 'Academic Clean', preview: 'linear-gradient(135deg, #F0F4F8, #D0D8E0)' },
  { key: 'gradient-modern', label: 'Gradient Modern', preview: 'linear-gradient(135deg, #6B3FA0, #E879F9)' },
  { key: 'ocean-deep', label: 'Ocean Deep', preview: 'linear-gradient(135deg, #0C2340, #1A6B8A)' },
  { key: 'sunset-warm', label: 'Sunset Warm', preview: 'linear-gradient(135deg, #E85D3A, #F4A261)' },
]
const categories = [
  { key: 'all', label: 'All' },
  { key: 'startup', label: 'Startup' },
  { key: 'business', label: 'Business' },
  { key: 'academic', label: 'Academic' },
]

import { Briefcase, Sparkles, GraduationCap } from 'lucide-vue-next'

const iconMap = { Briefcase, Sparkles, GraduationCap }

export default {
  name: 'SlidesLanding',
  components: iconMap,
  props: {
    modelValue: { type: String, default: '' },
    mode: { type: String, default: 'professional' },
    slideCount: { type: Number, default: 10 },
    theme: { type: String, default: 'powerpoint-dark' },
    loading: { type: Boolean, default: false },
    activeCategory: { type: String, default: 'all' },
    presentations: { type: Array, default: () => [] },
  },
  emits: ['update:modelValue', 'update:mode', 'update:slideCount', 'update:theme', 'update:activeCategory', 'send', 'open-presentation', 'delete-presentation'],
  data() {
    return { modes, slideCounts, themes, categories }
  },
  methods: {
    onInput(e) {
      const el = e.target
      el.style.height = 'auto'
      el.style.height = Math.min(el.scrollHeight, 320) + 'px'
      this.$emit('update:modelValue', el.value)
    },
    truncate(s, n) { return s && s.length > n ? s.slice(0, n) + '…' : s },
  },
}
</script>

<style scoped>
.lp-main { padding: 40px 48px 60px; display: flex; flex-direction: column; align-items: center; flex: 1; width: 100%; }
.lp-hero { text-align: center; margin-bottom: 24px; max-width: 640px; }
.lp-hero h1 { display: flex; flex-direction: column; align-items: center; gap: 6px; margin-bottom: 12px; }
.lp-hero h1 .lh-line1 { font-family: 'DM Serif Display', serif; font-size: clamp(26px, 3.6vw, 46px); font-weight: 400; line-height: 1.1; color: var(--text); animation: fadeUp 0.6s cubic-bezier(0.16,1,0.3,1) both; }
.lp-hero h1 .lh-line2 { font-family: 'DM Serif Display', serif; font-size: clamp(22px, 3vw, 40px); font-weight: 400; line-height: 1.1; color: var(--text); animation: fadeUp 0.6s cubic-bezier(0.16,1,0.3,1) 0.15s both; }
.lp-hero h1 .lh-em { font-weight: 700; background: linear-gradient(135deg, var(--text), var(--accent)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.lp-hero h1 .lh-accent { font-style: italic; font-weight: 700; background: linear-gradient(135deg, var(--accent), #FF8A5C, #FFB088); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; background-size: 200% 200%; animation: fadeUp 0.6s cubic-bezier(0.16,1,0.3,1) 0.3s both, shimmer 3s ease-in-out 0.6s infinite; position: relative; display: inline-block; }
.lp-hero h1 .lh-accent::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 2px; background: linear-gradient(90deg, transparent, var(--accent), #FF8A5C, transparent); border-radius: 2px; opacity: 0; animation: fadeIn 0.4s ease 0.7s both; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes shimmer { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
.lp-hero p { color: var(--text-muted); font-size: 15px; line-height: 1.6; }
.lp-badge { display: inline-block; padding: 5px 14px; border-radius: 999px; background: var(--accent-glow); border: 1px solid rgba(167,139,250,0.2); color: var(--accent); font-size: 12px; font-weight: 600; margin-bottom: 16px; }
.lp-prompt-card { background: var(--card); border: 1px solid var(--border-light); border-radius: 16px; padding: 6px; margin-bottom: 16px; transition: border-color 0.2s; width: 100%; max-width: 720px; }
.lp-prompt-card:focus-within { border-color: rgba(167,139,250,0.3); }
.lp-prompt-inner { display: flex; align-items: flex-end; gap: 4px; padding: 4px; }
.lp-prompt-inner textarea { flex: 1; border: none; outline: none; resize: none; font-family: var(--font); font-size: 15px; padding: 10px 8px; line-height: 1.5; background: transparent; color: var(--text); max-height: 320px; }
.lp-prompt-inner textarea::placeholder { color: var(--text-dim); }
.lp-send-btn { width: 38px; height: 38px; border-radius: 10px; border: none; background: var(--accent); color: #fff; cursor: pointer; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
.lp-send-btn:hover { opacity: 0.9; transform: scale(1.05); }
.lp-send-btn:active { transform: scale(0.93); }
.lp-send-btn:disabled { opacity: 0.25; cursor: not-allowed; transform: none; }
.lp-options { padding: 10px 12px 8px; display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; border-top: 1px solid var(--border); margin-top: 4px; }
.lp-opt-group { display: flex; flex-direction: column; gap: 6px; }
.lp-opt-group > label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; color: var(--text-dim); }
.lp-opt-chips { display: flex; gap: 4px; flex-wrap: wrap; }
.lp-chip { padding: 5px 10px; border-radius: 999px; border: 1px solid var(--border); background: transparent; font-size: 11px; font-weight: 500; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; gap: 4px; transition: all 0.2s; font-family: var(--font); }
.lp-chip:hover { border-color: var(--accent); color: var(--text); }
.lp-chip.active { background: var(--accent-glow); border-color: var(--accent); color: var(--accent); }
.lp-theme-group { min-width: 100%; }
.lp-theme-chips { display: flex; gap: 4px; flex-wrap: wrap; }
.lp-theme-chip { display: flex; align-items: center; gap: 4px; padding: 3px 8px 3px 3px; border-radius: 999px; border: 1px solid var(--border); background: transparent; cursor: pointer; transition: all 0.2s; font-family: var(--font); }
.lp-theme-chip:hover { border-color: var(--accent); }
.lp-theme-chip.active { border-color: var(--accent); background: var(--accent-glow); }
.ltc-preview { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
.ltc-label { font-size: 10px; color: var(--text-muted); white-space: nowrap; }
.lp-theme-chip.active .ltc-label { color: var(--accent); }
.lp-categories { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; justify-content: center; }
.lp-cat { padding: 6px 16px; border-radius: 999px; border: 1px solid var(--border); background: transparent; font-size: 13px; font-weight: 500; cursor: pointer; color: var(--text-muted); transition: all 0.2s; font-family: var(--font); }
.lp-cat:hover { border-color: var(--accent); color: var(--text); }
.lp-cat.active { background: var(--accent-glow); border-color: var(--accent); color: var(--accent); }
.lp-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; width: 100%; }
.lp-recent { width: 100%; margin: 8px 0 16px; }
.lp-r-head { display: flex; align-items: center; gap: 7px; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 10px; padding: 0 4px; }
.lp-r-head svg { color: var(--accent); }
.lp-r-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; }
.lp-r-card { border-radius: var(--radius); overflow: hidden; background: var(--card); border: 1px solid var(--border); cursor: pointer; transition: all 0.2s; position: relative; }
.lp-r-card:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(167,139,250,0.12); }
.lp-r-card-top { height: 90px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; position: relative; }
.lp-r-card-top svg { width: 22px; height: 22px; }
.lp-r-count { font-size: 11px; color: rgba(255,255,255,0.5); font-weight: 500; }
.lp-r-del { position: absolute; top: 6px; right: 6px; width: 22px; height: 22px; border-radius: 50%; border: none; background: rgba(0,0,0,0.3); color: rgba(255,255,255,0.5); cursor: pointer; display: flex; align-items: center; justify-content: center; opacity: 0; transition: all 0.15s; z-index: 2; }
.lp-r-card:hover .lp-r-del { opacity: 1; }
.lp-r-del:hover { background: rgba(255,69,58,0.7); color: #fff; }
.lp-r-card-body { padding: 10px; }
.lp-r-name { font-size: 12px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 2px; }
.lp-r-date { font-size: 10px; color: var(--text-dim); }
</style>
