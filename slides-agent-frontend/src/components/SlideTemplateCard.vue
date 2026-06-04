<template>
  <div class="lp-card" :style="transform" @mousemove="onHover" @mouseleave="$emit('leave')" @click="$emit('select', card)">
    <div class="lpc-icon" v-html="card.icon"></div>
    <div class="lpc-label">{{ card.label }}</div>
    <div class="lpc-desc">{{ card.desc }}</div>
  </div>
</template>

<script>
export default {
  name: 'SlideTemplateCard',
  props: {
    card: { type: Object, required: true },
    transform: { type: String, default: '' },
  },
  emits: ['hover', 'leave', 'select'],
  methods: {
    onHover(e) {
      const el = e.currentTarget
      const r = el.getBoundingClientRect()
      const px = ((e.clientX - r.left) / r.width * 100).toFixed(1)
      const py = ((e.clientY - r.top) / r.height * 100).toFixed(1)
      el.style.setProperty('--mx', px + '%')
      el.style.setProperty('--my', py + '%')
      const x = (px / 100) - 0.5
      const y = (py / 100) - 0.5
      this.$emit('hover', {
        index: this._uid,
        transform: `perspective(500px) rotateX(${y * -12}deg) rotateY(${x * 12}deg) scale(1.03)`,
      })
    },
  },
}
</script>

<style scoped>
.lp-card {
  border-radius: var(--radius);
  background: var(--card);
  border: 1px solid var(--border);
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.2s ease, border-color 0.2s;
  padding: 18px 16px;
  text-align: center;
  width: 180px;
  position: relative;
  overflow: hidden;
}
.lp-card::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: radial-gradient(600px circle at var(--mx,50%) var(--my,50%), rgba(167,139,250,0.12), transparent 50%);
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
}
.lp-card:hover { border-color: var(--accent); background: var(--elevated); box-shadow: 0 8px 32px rgba(167,139,250,0.18), inset 0 0 0 1px rgba(167,139,250,0.08); }
.lp-card:hover::before { opacity: 1; }
.lpc-icon { margin-bottom: 10px; position: relative; z-index: 1; color: var(--accent); }
.lpc-label { font-size: 14px; font-weight: 600; margin-bottom: 3px; color: var(--text); position: relative; z-index: 1; }
.lpc-desc { font-size: 11px; color: var(--text-dim); position: relative; z-index: 1; }
</style>
