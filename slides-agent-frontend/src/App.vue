<template>
  <div class="app">
    <div class="toast" :class="toast.visible ? 'show' : ''" :style="{ background: toast.color }">{{ toast.text }}</div>
    <LoginModal :visible="showLoginModal" agent-name="SlidesAgent" @close="showLoginModal = false" @logged-in="onLoggedIn" />

    <router-view v-if="isStandaloneRoute" />

    <template v-else-if="isAppRoute">
    <Transition name="page" mode="out-in">
      <!-- Landing -->
      <div v-if="!workspaceActive" key="landing" class="landing">
        <header class="lp-header">
          <div class="lp-logo">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
            <span>SlidesAgent</span>
          </div>
          <div class="lp-header-right">
            <router-link :to="{ name: 'Dashboard' }" class="lp-h-link">My Presentations</router-link>
            <router-link :to="{ name: 'Pricing' }" class="lp-h-link">Pricing</router-link>
            <template v-if="isAuthenticated">
              <div class="user-menu" ref="userMenu">
                <button @click="userMenuOpen = !userMenuOpen" class="user-trigger">
                  <span class="user-avatar">{{ userInitial }}</span>
                  <span class="user-name">{{ authState.user?.name || 'User' }}</span>
                  <span class="user-plan">{{ authState.plan }}</span>
                </button>
                <Transition name="menu">
                  <div class="user-dropdown" v-if="userMenuOpen">
                    <div class="ud-user">
                      <span class="ud-name">{{ authState.user?.name || 'User' }}</span>
                      <span class="ud-email">{{ authState.user?.email || '' }}</span>
                    </div>
                    <div class="ud-usage">
                      <div class="ud-u-label">Presentations this month</div>
                      <div class="ud-u-bar"><div class="ud-u-fill" :style="{ width: usagePercent + '%' }"></div></div>
                      <div class="ud-u-text">{{ authState.usage.generated }} / {{ authState.usageLimit.generated }}</div>
                    </div>
                    <router-link :to="{ name: 'Settings' }" class="ud-item" @click="userMenuOpen = false">Settings</router-link>
                    <router-link :to="{ name: 'Pricing' }" class="ud-item" @click="userMenuOpen = false">Billing & Plan</router-link>
                    <div class="ud-divider"></div>
                    <button class="ud-item ud-logout" @click="handleLogout">Sign out</button>
                  </div>
                </Transition>
              </div>
            </template>
            <template v-else>
              <button @click="showLoginModal = true" class="lp-h-link" style="background:none;border:none;cursor:pointer;font:inherit;color:inherit">Sign in</button>
              <a :href="`${signupBaseUrl}/signup`" target="_blank" class="lp-h-btn">Get Started</a>
            </template>
          </div>
        </header>

        <SlidesLanding :key="'landing-' + landingKey" v-model="prompt" :mode="mode" :slide-count="slideCount" :theme="theme" :loading="loading" :active-category="activeCategory" :presentations="savedPresentations" @update:mode="mode = $event" @update:slide-count="slideCount = $event" @update:theme="theme = $event" @update:active-category="activeCategory = $event" @send="doLandingSend" @open-presentation="openPresentation" @delete-presentation="deletePresentation">
          <template #cards>
            <SlideTemplateCard v-for="(card, i) in filteredCards" :key="card.type" :card="card" :transform="cardTforms[i]" @hover="onCardHover($event, i)" @leave="cardTforms[i] = ''" @select="useTemplate" />
          </template>
        </SlidesLanding>
      </div>

      <!-- Workspace -->
      <div v-else key="workspace" class="workspace">
        <header class="ws-header">
          <div class="ws-header-left">
            <button @click="goToLanding" class="ws-back-btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </button>
            <div class="ws-header-divider"></div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
            <span class="ws-title">SlidesAgent</span>
          </div>
          <div class="ws-header-center">
            <span class="ws-slide-counter" v-if="slides.length">{{ currentSlideIndex + 1 }} / {{ slides.length }}</span>
          </div>
          <div class="ws-header-right">
            <div class="ws-zoom">
              <button @click="zoomOut">−</button>
              <span>{{ Math.round(zoom * 100) }}%</span>
              <button @click="zoomIn">+</button>
            </div>
            <div class="export-wrap" ref="exportWrap">
              <button @click="toggleExport" class="export-trigger">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export
              </button>
              <Transition name="menu">
                <div class="export-menu" v-if="exportOpen">
                  <button class="em-item" @click="doExport('pptx')"><span class="em-label">Export PPTX</span></button>
                  <button class="em-item" @click="doExport('pdf')"><span class="em-label">Export PDF</span></button>
                  <button class="em-item" @click="doExport('md')"><span class="em-label">Export Markdown</span></button>
                  <div class="em-divider"></div>
                  <button class="em-item" @click="doExport('png')"><span class="em-label">Export as Images</span></button>
                </div>
              </Transition>
            </div>
            <div class="user-menu" ref="wsUserMenu">
              <button @click="userMenuOpen = !userMenuOpen" class="user-trigger">
                <span class="user-avatar">{{ userInitial }}</span>
              </button>
              <Transition name="menu">
                <div class="user-dropdown" v-if="userMenuOpen">
                  <div class="ud-user">
                    <span class="ud-name">{{ authState.user?.name || 'User' }}</span>
                    <span class="ud-email">{{ authState.user?.email || '' }}</span>
                  </div>
                  <div class="ud-usage">
                    <div class="ud-u-label">Presentations this month</div>
                    <div class="ud-u-bar"><div class="ud-u-fill" :style="{ width: usagePercent + '%' }"></div></div>
                    <div class="ud-u-text">{{ authState.usage.generated }} / {{ authState.usageLimit.generated }}</div>
                  </div>
                  <router-link :to="{ name: 'Settings' }" class="ud-item" @click="userMenuOpen = false">Settings</router-link>
                  <router-link :to="{ name: 'Pricing' }" class="ud-item" @click="userMenuOpen = false">Billing & Plan</router-link>
                  <div class="ud-divider"></div>
                  <button class="ud-item ud-logout" @click="handleLogout">Sign out</button>
                </div>
              </Transition>
            </div>
          </div>
        </header>

        <div class="ws-body">
          <aside class="chat-panel">
            <div class="chat-header">
              <div class="chat-header-left">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>AI Chat</span>
              </div>
            </div>
            <div class="chat-messages" ref="chatMessages">
              <div v-if="!messages.length && !loading" class="chat-empty">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Chat with AI to refine your slides</span>
              </div>
              <TransitionGroup name="msg">
                <div v-for="(msg, i) in messages" :key="i" :class="['msg', msg.role]">
                  <div class="msg-icon">
                    <svg v-if="msg.role === 'user'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/></svg>
                  </div>
                  <div class="msg-content">{{ msg.text }}</div>
                </div>
              </TransitionGroup>
              <div v-if="loading && messages.length" class="msg agent">
                <div class="msg-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/></svg>
                </div>
                <div class="msg-content"><span class="loading-dots"><span>.</span><span>.</span><span>.</span></span></div>
              </div>
            </div>
            <div class="chat-input-area">
              <div class="ci-row">
                <textarea v-model="chatText" placeholder="Ask me to edit, improve, or modify this slide..." rows="1" @input="autoResizeChat" @keydown.enter.prevent="sendChat"></textarea>
                <button @click="sendChat" :disabled="!chatText.trim() || loading" class="chat-send-btn">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </button>
              </div>
            </div>
          </aside>

          <main class="editor-panel">
            <div v-if="loading && !slides.length" class="generating-overlay">
              <div class="gen-bg">
                <div class="gen-bg-orb orb-1"></div>
                <div class="gen-bg-orb orb-2"></div>
              </div>
              <div class="gen-content">
                <div class="gen-icon-wrap">
                  <div class="gen-icon-ring"></div>
                  <div class="gen-icon-ring gen-icon-ring-2"></div>
                  <div class="gen-icon">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
                  </div>
                </div>
                <h3 class="gen-title">Generating Your Presentation</h3>
                <div class="gen-status">{{ genStatus }}</div>
                <div class="gen-progress">
                  <div class="gen-progress-bar">
                    <div class="gen-progress-fill" :style="{ width: genProgress + '%' }"></div>
                  </div>
                  <div class="gen-progress-label">{{ genProgress }}%</div>
                </div>
                <p class="gen-hint">This usually takes a few seconds</p>
              </div>
            </div>
            <div v-if="loading && slides.length" class="loading-bar"><div class="loading-bar-inner"></div></div>

            <!-- Empty state -->
            <div v-if="!slides.length && !loading" class="editor-empty">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-dim)" stroke-width="1" stroke-linecap="round"><rect x="2" y="4" width="20" height="14" rx="3"/><line x1="8" y1="22" x2="16" y2="22"/><line x1="12" y1="18" x2="12" y2="22"/></svg>
              <span>Your presentation will appear here</span>
            </div>

            <!-- Toolbar -->
            <div class="slide-toolbar-wrap" v-if="slides.length">
              <div class="slide-toolbar">
                <div class="tb-scroll">
                  <div class="tb-row">
                    <select class="tb-select" v-model="theme" title="Theme">
                      <option v-for="(tc, key) in themeColors" :key="key" :value="key">{{ formatThemeLabel(key) }}</option>
                    </select>
                    <span class="tb-divider"></span>

                    <select class="tb-select" :value="currentSlide.fontFamily || ''" @change="setFormat('fontFamily', $event.target.value)" title="Font family">
                      <option value="">Default</option>
                      <option value="Inter, sans-serif">Inter</option>
                      <option value="Arial, sans-serif">Arial</option>
                      <option value="Calibri, sans-serif">Calibri</option>
                      <option value="Georgia, serif">Georgia</option>
                      <option value="'Times New Roman', serif">Times New Roman</option>
                    </select>

                    <select class="tb-select tb-size" :value="currentSlide.fontSize || ''" @change="setFormat('fontSize', $event.target.value)" title="Font size">
                      <option value="">Auto</option>
                      <option value="10px">10pt</option>
                      <option value="12px">12pt</option>
                      <option value="14px">14pt</option>
                      <option value="16px">16pt</option>
                      <option value="18px">18pt</option>
                      <option value="20px">20pt</option>
                      <option value="24px">24pt</option>
                    </select>
                    <span class="tb-divider"></span>

                    <button class="tb-btn" :class="{ active: currentSlide.bold }" @click="toggleFormat('bold')" title="Bold (Ctrl+B)"><b>B</b></button>
                    <button class="tb-btn" :class="{ active: currentSlide.italic }" @click="toggleFormat('italic')" title="Italic (Ctrl+I)"><i>I</i></button>
                    <button class="tb-btn" :class="{ active: currentSlide.underline }" @click="toggleFormat('underline')" title="Underline (Ctrl+U)"><u>U</u></button>
                    <span class="tb-divider"></span>

                    <button class="tb-btn" :class="{ active: !currentSlide.textAlign || currentSlide.textAlign === 'left' }" @click="setFormat('textAlign', 'left')" title="Align left">≡<span class="tb-al-label">L</span></button>
                    <button class="tb-btn" :class="{ active: currentSlide.textAlign === 'center' }" @click="setFormat('textAlign', 'center')" title="Center">≡<span class="tb-al-label">C</span></button>
                    <button class="tb-btn" :class="{ active: currentSlide.textAlign === 'right' }" @click="setFormat('textAlign', 'right')" title="Align right">≡<span class="tb-al-label">R</span></button>
                    <span class="tb-divider"></span>

                    <label class="tb-color-wrap" title="Text color">
                      <span class="tb-color-label">A</span>
                      <input type="color" class="tb-color" :value="currentSlide.textColor || '#ffffff'" @input="setFormat('textColor', $event.target.value)" />
                    </label>
                    <span class="tb-divider"></span>

                    <button class="tb-btn" @click="addImageToSlide" title="Add image">🖼</button>
                    <button class="tb-btn" @click="duplicateSlide" title="Duplicate slide">⧉</button>
                    <button class="tb-btn" @click="deleteSlide" title="Delete slide">🗑</button>
                    <span class="tb-divider"></span>
                    <button class="tb-btn" :class="{ active: currentSlide.notes }" @click="editNotes" title="Edit speaker notes">📝</button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Slides -->
            <div v-if="slides.length" class="editor-content">
              <div class="slide-canvas-wrap">
                <div class="slide-canvas" :style="canvasStyle">
                  <div class="sc-slide-num">{{ currentSlideIndex + 1 }}</div>
                  <div class="sc-title" ref="slideTitle" contenteditable="true" @input="onSlideTitleInput">{{ currentSlide.title }}</div>
                  <div class="sc-body" ref="slideBody" contenteditable="true" @input="onSlideBodyInput"></div>
                  <div class="sc-notes" v-if="currentSlide.notes">📝 {{ currentSlide.notes }}</div>
                </div>
              </div>

              <div class="slide-thumbnails">
                <button v-for="(slide, i) in slides" :key="i" :class="['st-item', { active: i === currentSlideIndex }]" @click="currentSlideIndex = i">
                  <div class="st-num">{{ i + 1 }}</div>
                  <div class="st-title">{{ slide.title || 'Slide ' + (i + 1) }}</div>
                </button>
              </div>
            </div>
          </main>
        </div>
      </div>
    </Transition>
    </template>
  </div>
</template>

<script>
import api, { difyAPI, agentApi } from './services/api.js'
import { authState } from './store/auth.js'
import SlideTemplateCard from './components/SlideTemplateCard.vue'
import SlidesLanding from './components/SlidesLanding.vue'
import LoginModal from '@shared/LoginModal.vue'
import DOMPurify from 'dompurify'

const themeColors = {
  'powerpoint-dark': { bg: '#1B1B20', surface: '#232329', accent: '#D04423', text: '#F0F0F0', muted: '#9E9EA8' },
  'corporate-blue': { bg: '#1a2a3a', surface: '#1e3a5a', accent: '#0071E3', text: '#ffffff', muted: '#8E9EAF' },
  'minimal-white': { bg: '#f0f0f2', surface: '#ffffff', accent: '#D04423', text: '#1D1D1F', muted: '#8E8E93' },
  'startup-dark': { bg: '#1a1a1a', surface: '#2a2a2a', accent: '#FF453A', text: '#ffffff', muted: '#8E8E93' },
  'elegant-black': { bg: '#0a0a0a', surface: '#1a1a1a', accent: '#FFFFFF', text: '#ffffff', muted: '#6E6E73' },
  'academic-clean': { bg: '#e8ecf0', surface: '#ffffff', accent: '#0056A4', text: '#1D1D1F', muted: '#6E6E73' },
  'gradient-modern': { bg: '#1a0a2e', surface: '#2a1a3e', accent: '#A855F7', text: '#ffffff', muted: '#9B8EBF' },
  'ocean-deep': { bg: '#081a2e', surface: '#0c2a4a', accent: '#1A8BCA', text: '#ffffff', muted: '#7A9AB5' },
  'sunset-warm': { bg: '#1a0e08', surface: '#2a1e18', accent: '#E85D3A', text: '#ffffff', muted: '#B8967A' },
}

const categories = [
  { key: 'all', label: 'All' },
  { key: 'startup', label: 'Startup' },
  { key: 'business', label: 'Business' },
  { key: 'academic', label: 'Academic' },
]

const templateCards = [
  { type: 'startup', label: 'Startup Pitch Deck', desc: '12 slides — perfect for fundraising', icon: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>', prompt: 'Create a comprehensive startup pitch deck presentation covering: problem statement, solution, market size, business model, competitive landscape, traction, team, financial projections, and ask. Company: a B2B SaaS platform using AI to automate customer support for e-commerce businesses. Target market: mid-size e-commerce companies with 50-500 employees. Revenue: $2M ARR growing 15% MoM. Team: 12 people across engineering, sales, and operations.' },
  { type: 'business', label: 'Business Review', desc: '10 slides — quarterly performance', icon: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>', prompt: 'Create a professional business review presentation for Q4 2025. Include: executive summary, revenue highlights, key metrics and KPIs, team achievements, challenges faced, market analysis, strategic initiatives for next quarter, resource requirements, and closing remarks. Company: a mid-size consulting firm with 200 employees across 5 offices. Revenue grew 18% YoY to $45M.' },
  { type: 'academic', label: 'Academic Lecture', desc: '15 slides — research & presentation', icon: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>', prompt: 'Create an academic lecture presentation on "The Impact of Machine Learning on Modern Healthcare Diagnostics." Include: title slide, abstract, introduction to AI in healthcare, overview of ML algorithms used in diagnostics, case study 1 (radiology imaging), case study 2 (pathology), case study 3 (predictive analytics), methodology, results and findings, limitations, ethical considerations, future directions, conclusion, and references section.' },
  { type: 'startup', label: 'Marketing Strategy', desc: '10 slides — campaign planning', icon: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>', prompt: 'Create a marketing strategy presentation for launching a new product. Include: market overview, target audience analysis, competitive landscape, brand positioning, marketing channels strategy (social media, email, content), campaign timeline, budget allocation, KPI targets, and expected ROI. Product: a plant-based protein powder for athletes. Target: fitness enthusiasts aged 25-45. Budget: $200K for 6-month campaign.' },
  { type: 'business', label: 'Consulting Framework', desc: '12 slides — strategic analysis', icon: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>', prompt: 'Create a consulting framework presentation analyzing a client\'s operations for optimization. Include: executive summary, current state analysis (organizational structure, processes, technology stack), SWOT analysis, key findings from stakeholder interviews, process inefficiencies identified, recommended improvements, implementation roadmap with phases, resource requirements, expected outcomes and KPIs, risk assessment, and next steps. Client: a mid-size logistics company with 500+ vehicles and 3 distribution centers.' },
]

export default {
  name: 'App',
  components: { SlideTemplateCard, SlidesLanding, LoginModal },
  data() {
    return {
      prompt: '',
      workspaceActive: false,
      mode: 'professional',
      slideCount: 10,
      theme: 'powerpoint-dark',
      slides: [],
      slideData: null,
      currentSlideIndex: 0,
      loading: false,
      zoom: 1,
      chatText: '',
      messages: [],
      conversationId: '',
      activeCategory: 'all',
      genStatus: 'Analyzing your request...',
      genProgress: 0,
      genTimer: null,
      genStatuses: [
        'Analyzing your request...',
        'Designing slide layouts...',
        'Generating content...',
        'Applying theme...',
        'Structuring slides...',
        'Polishing visuals...',
        'Finalizing your presentation...',
      ],
      categories, templateCards, themeColors,
      toast: { text: '', visible: false, color: '#a78bfa' }, toastTimer: null,
      exportOpen: false, cardTforms: [], userMenuOpen: false, presentationId: null,
      showLoginModal: false, pendingAction: null, landingKey: 0,
    }
  },
  computed: {
    isAuthenticated() { return authState.isAuthenticated },
    authState() { return authState },
    userInitial() { return (authState.user?.name || 'U')[0].toUpperCase() },
    signupBaseUrl() { return import.meta.env.VITE_SA_FRONTEND_URL || 'http://localhost:5173' },
    savedPresentations() {
      try { return JSON.parse(localStorage.getItem('slidesagent_presentations') || '[]') }
      catch { return [] }
    },
    isStandaloneRoute() {
      const standalone = ['Welcome', 'Pricing', 'Settings', 'Dashboard', 'AuthCallback']
      return standalone.includes(this.$route?.name)
    },
    isAppRoute() { return this.$route?.name === 'App' },
    filteredCards() {
      if (this.activeCategory === 'all') return this.templateCards
      return this.templateCards.filter(c => c.type === this.activeCategory)
    },
    currentSlide() {
      return this.slides[this.currentSlideIndex] || {}
    },
    canvasStyle() {
      const tc = themeColors[this.theme] || themeColors['corporate-blue']
      const slide = this.currentSlide
      const style = {
        background: slide.slideBg || `linear-gradient(135deg, ${tc.bg}, ${tc.surface})`,
        color: slide.textColor || tc.text,
        transform: `scale(${this.zoom})`,
      }
      if (slide.fontFamily) style.fontFamily = slide.fontFamily
      if (slide.textAlign) style['--slide-align'] = slide.textAlign
      return style
    },
  },
  methods: {
    onLoggedIn(data) {
      authState.login(data.token, data.user, data.user?.subscription || null)
      this.showLoginModal = false
      this.$nextTick(() => {
        if (this.pendingAction === 'doLandingSend') { this.pendingAction = null; this.doLandingSend() }
      })
    },
    genId() { return crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16) }) },
    startGeneratingAnimation() {
      this.genProgress = 0
      this.genStatus = 'Analyzing your request...'
      let step = 0
      clearInterval(this.genTimer)
      this.genTimer = setInterval(() => {
        step++
        if (step < this.genStatuses.length) {
          this.genStatus = this.genStatuses[step]
        }
        const target = Math.min(step * 14, 92)
        if (this.genProgress < target) {
          this.genProgress = target
        }
      }, 900)
    },
    stopGeneratingAnimation() {
      clearInterval(this.genTimer)
      this.genProgress = 100
      this.genStatus = 'Done!'
    },
    loadPresentations() {
      this.landingKey++
    },
    onCardHover(data, i) { this.cardTforms[i] = data.transform },
    toastMsg(text, color = '#a78bfa') {
      this.toast.text = text; this.toast.color = color; this.toast.visible = true
      clearTimeout(this.toastTimer)
      this.toastTimer = setTimeout(() => { this.toast.visible = false }, 2800)
    },

    autoResizeChat(e) {
      const el = e.target
      el.style.height = 'auto'; el.style.height = Math.min(el.scrollHeight, 120) + 'px'
    },
    useTemplate(card) {
      this.prompt = card.prompt
      this.$nextTick(() => {
        const ta = document.querySelector('.lp-prompt-inner textarea')
        if (ta) { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 320) + 'px' }
      })
      this.doLandingSend()
    },
    async doLandingSend() {
      if (!this.prompt.trim() || this.loading) return
      if (!this.isAuthenticated) {
        this.pendingAction = 'doLandingSend'
        this.showLoginModal = true
        return
      }
      if (authState.isOverLimit) {
        this.toastMsg('You\'ve hit your monthly limit. Upgrade to generate more presentations.', '#ff9f0a')
        this.$router.push({ name: 'Pricing' })
        return
      }
      this.messages = [{ role: 'user', text: this.prompt }]
      this.workspaceActive = true; this.loading = true
      this.startGeneratingAnimation()
      this.conversationId = this.genId()
      this.slides = []
      this.$nextTick(() => this.scrollChat())
      try {
        const api = difyAPI()
        const res = await api.generateSlides(this.prompt, this.mode, this.slideCount, this.theme, '', this.conversationId)
        let raw = res.data.reply || res.data.data?.outputs?.text || res.data.data?.outputs?.result || res.data.data?.outputs?.output
        if (!raw) throw new Error('No output from workflow')
        raw = raw.replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/i, '')
        const jsonMatch = raw.match(/\{[\s\S]*\}/)
        if (jsonMatch) {
          const data = JSON.parse(jsonMatch[0])
          this.slides = data.slides || data.presentation || []
          this.slideData = data
          this.currentSlideIndex = 0
          this.messages.push({ role: 'agent', text: `Generated ${this.slides.length} slides! You can edit them or ask for changes.` })
          this.toastMsg(`Presentation with ${this.slides.length} slides generated!`)
          this.savePresentation()
        } else {
          // Non-JSON response — parse markdown into slides
          const parsed = this.parseMarkdownSlides(raw, this.prompt)
          this.slides = parsed.slides
          this.currentSlideIndex = 0
          this.messages.push({ role: 'agent', text: `Generated ${this.slides.length} slide${this.slides.length > 1 ? 's' : ''}. You can edit or ask for changes.` })
          this.toastMsg(`Presentation with ${this.slides.length} slides generated!`)
          this.savePresentation()
        }
      } catch {
        this.messages.push({ role: 'agent', text: 'Sorry, generation failed. Please try again.' })
        this.toastMsg('Generation failed', '#ff453a')
      } finally { this.stopGeneratingAnimation(); this.loading = false; this.$nextTick(() => this.scrollChat()) }
    },
    async sendChat() {
      if (!this.chatText.trim() || this.loading) return
      const text = this.chatText
      this.messages.push({ role: 'user', text }); this.chatText = ''
      this.loading = true
      this.startGeneratingAnimation()
      this.$nextTick(() => this.scrollChat())
      try {
        const api = difyAPI()
        const title = this.slideData?.title || this.prompt || 'Presentation'
        const res = await api.refineDeck(title, { slides: this.slides, theme: this.theme, mode: this.mode }, text, this.conversationId)
        let raw = res.data.reply || res.data.data?.outputs?.text || res.data.data?.outputs?.result || res.data.data?.outputs?.output
        if (!raw) throw new Error('No response')
        raw = raw.replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/i, '')
        const jsonMatch = raw.match(/\{[\s\S]*\}/)
        if (jsonMatch) {
          const data = JSON.parse(jsonMatch[0])
          if (data.slides) this.slides = data.slides
          else if (data.presentation) this.slides = data.presentation
          this.currentSlideIndex = Math.min(this.currentSlideIndex, this.slides.length - 1)
          this.messages.push({ role: 'agent', text: 'Updated! Take a look at the changes.' })
          this.savePresentation()
        } else {
          const parsed = this.parseMarkdownSlides(raw, this.prompt || 'Updated Presentation')
          if (parsed.slides.length) {
            this.slides = parsed.slides
            this.currentSlideIndex = Math.min(this.currentSlideIndex, this.slides.length - 1)
            this.messages.push({ role: 'agent', text: `Updated with ${this.slides.length} slide${this.slides.length > 1 ? 's' : ''}!` })
            this.savePresentation()
          } else {
            this.messages.push({ role: 'agent', text: raw })
          }
        }
      } catch {
        this.messages.push({ role: 'agent', text: 'Sorry, refinement failed.' })
      } finally { this.stopGeneratingAnimation(); this.loading = false; this.$nextTick(() => this.scrollChat()) }
    },
    parseMarkdownSlides(text, defaultTitle) {
      const lines = text.split('\n')
      const slides = []
      let current = null

      for (const line of lines) {
        const trimmed = line.trim()
        const hMatch = trimmed.match(/^#{1,3}\s+(.+)/)
        if (hMatch) {
          if (current) slides.push(current)
          current = { title: hMatch[1], content: [], notes: '' }
          continue
        }
        const sepMatch = trimmed.match(/^---+$/)
        if (sepMatch) {
          if (current) slides.push(current)
          current = null
          continue
        }
        if (!current) {
          current = { title: defaultTitle?.slice(0, 60) || 'Slide', content: [], notes: '' }
        }
        if (trimmed) current.content.push(trimmed)
      }
      if (current) slides.push(current)

      if (!slides.length) {
        slides.push({ title: defaultTitle?.slice(0, 60) || 'Presentation', content: [text.slice(0, 2000)], notes: '' })
      }

      return { slides }
    },
    renderSlideContent(slide) {
      if (!slide) return ''
      if (slide.html) return this.sanitizeHtml(slide.html)
      if (Array.isArray(slide.content)) {
        const items = slide.content.map(item => {
          const text = typeof item === 'object' ? item.text : item
          if (item.style === 'image') {
            return `<div class="sc-image"><img src="${this.escapeHtml(item.src || '')}" alt="${this.escapeHtml(item.alt || '')}" /><span class="sc-image-caption">${this.escapeHtml(item.caption || '')}</span></div>`
          }
          const escaped = this.escapeHtml(text)
          if (item.style === 'subtitle') return `<p style="font-size:1.1em;opacity:.8;margin-top:0.5rem">${escaped}</p>`
          if (item.style === 'quote') return `<blockquote style="border-left:3px solid var(--accent);padding-left:1rem;margin:.5rem 0;font-style:italic">${escaped}</blockquote>`
          const styledText = this.wrapStyledText(escaped, slide)
          return `<li>${styledText}</li>`
        }).join('')
        return items.includes('<li>') ? `<ul>${items}</ul>` : items
      }
      if (typeof slide.content === 'string') return `<p>${this.escapeHtml(slide.content)}</p>`
      return ''
    },
    wrapStyledText(escaped, slide) {
      let t = escaped || ''
      if (slide.bold) t = `<strong>${t}</strong>`
      if (slide.italic) t = `<em>${t}</em>`
      if (slide.underline) t = `<span style="text-decoration:underline">${t}</span>`
      return t
    },
    escapeHtml(str) {
      if (!str) return ''
      return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')
    },
    sanitizeHtml(html) {
      if (!html) return ''
      return DOMPurify.sanitize(html, {
        ALLOWED_TAGS: ['p', 'ul', 'ol', 'li', 'strong', 'em', 'u', 'span', 'blockquote', 'img', 'a', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'hr', 'sub', 'sup', 'code', 'pre'],
        ALLOWED_ATTR: ['href', 'src', 'alt', 'style', 'class', 'target', 'rel', 'title'],
      })
    },
    goToLanding() {
      this.workspaceActive = false; this.loading = false; this.slides = []; this.messages = []; this.zoom = 1
      this.currentSlideIndex = 0; this.prompt = ''
    },
    zoomIn() { this.zoom = Math.min(this.zoom + 0.1, 1.5) },
    zoomOut() { this.zoom = Math.max(this.zoom - 0.1, 0.5) },
    scrollChat() { this.$nextTick(() => { const el = this.$refs.chatMessages; if (el) el.scrollTop = el.scrollHeight }) },
    onSlideBodyInput() {
      const slide = this.slides[this.currentSlideIndex]
      if (!slide || !this.$refs.slideBody) return
      slide.html = this.$refs.slideBody.innerHTML
      this.savePresentation()
    },
    onSlideTitleInput() {
      const slide = this.slides[this.currentSlideIndex]
      if (!slide || !this.$refs.slideTitle) return
      slide.title = this.$refs.slideTitle.innerText
      this.savePresentation()
    },
    execFormat(cmd, value = null) {
      // Only focus body if nothing is currently focused/selected
      const active = document.activeElement
      if (!active || active === document.body) {
        if (this.$refs.slideBody) this.$refs.slideBody.focus()
      }
      document.execCommand(cmd, false, value)
      // Save from whichever element has the selection
      const slide = this.slides[this.currentSlideIndex]
      if (!slide) return
      if (this.$refs.slideTitle && document.activeElement === this.$refs.slideTitle) {
        slide.title = this.$refs.slideTitle.innerText
      }
      if (this.$refs.slideBody && this.$refs.slideBody.innerHTML) {
        slide.html = this.$refs.slideBody.innerHTML
      }
      this.savePresentation()
    },
    toggleFormat(prop) {
      const cmdMap = { bold: 'bold', italic: 'italic', underline: 'underline' }
      this.execFormat(cmdMap[prop])
      // Track state for toolbar active indicator
      const slide = this.slides[this.currentSlideIndex]
      if (slide) slide[prop] = !slide[prop]
    },
    setFormat(prop, value) {
      const slide = this.slides[this.currentSlideIndex]
      if (prop === 'fontFamily') {
        this.execFormat('fontName', value || 'Inter')
        if (slide) { if (!value) delete slide[prop]; else slide[prop] = value }
        return
      }
      if (prop === 'fontSize') {
        this.execFormat('fontSize', value ? value.replace('px','') : '3')
        if (slide) { if (!value) delete slide[prop]; else slide[prop] = value }
        return
      }
      if (prop === 'textColor') {
        this.execFormat('foreColor', value || '#ffffff')
        if (slide) slide[prop] = value || '#ffffff'
        return
      }
      if (prop === 'textAlign') {
        const alignMap = { left: 'justifyLeft', center: 'justifyCenter', right: 'justifyRight' }
        this.execFormat(alignMap[value] || 'justifyLeft')
        if (slide) { if (!value || value === 'left') delete slide[prop]; else slide[prop] = value }
        return
      }
    },
    formatThemeLabel(key) {
      const labels = { 'powerpoint-dark': 'PowerPoint Dark', 'corporate-blue': 'Corporate Blue', 'minimal-white': 'Minimal White', 'startup-dark': 'Startup Dark', 'elegant-black': 'Elegant Black', 'academic-clean': 'Academic Clean', 'gradient-modern': 'Gradient Modern', 'ocean-deep': 'Ocean Deep', 'sunset-warm': 'Sunset Warm' }
      return labels[key] || key
    },
    duplicateSlide() {
      if (!this.slides.length) return
      const clone = JSON.parse(JSON.stringify(this.slides[this.currentSlideIndex]))
      clone.id = 'slide-' + (this.slides.length + 1) + '-' + Date.now()
      this.slides.splice(this.currentSlideIndex + 1, 0, clone)
      this.currentSlideIndex++
      this.savePresentation()
      this.toastMsg('Slide duplicated')
    },
    deleteSlide() {
      if (this.slides.length <= 1) { this.toastMsg('Cannot delete the only slide', '#ff9f0a'); return }
      this.slides.splice(this.currentSlideIndex, 1)
      if (this.currentSlideIndex >= this.slides.length) this.currentSlideIndex = this.slides.length - 1
      this.savePresentation()
      this.toastMsg('Slide deleted')
    },
    editNotes() {
      const slide = this.slides[this.currentSlideIndex]
      if (!slide) return
      const notes = prompt('Edit speaker notes for this slide:', slide.notes || '')
      if (notes === null) return
      if (notes.trim()) slide.notes = notes.trim()
      else delete slide.notes
      this.savePresentation()
      this.toastMsg(slide.notes ? 'Notes saved' : 'Notes cleared')
    },
    addImageToSlide() {
      const slide = this.slides[this.currentSlideIndex]
      if (!slide) return
      const src = prompt('Enter image URL:', '')
      if (!src || !src.trim()) return
      const alt = prompt('Image description (optional):', '') || ''
      if (!Array.isArray(slide.content)) slide.content = slide.content ? [{ text: String(slide.content), style: 'bullet' }] : []
      slide.content.push({ src: src.trim(), alt: alt, style: 'image', caption: '' })
      this.savePresentation()
      this.toastMsg('Image added to slide')
    },
    toggleExport() { this.exportOpen = !this.exportOpen },
    doExport(fmt) {
      this.exportOpen = false
      if (!this.slides.length) return
      if (fmt === 'md') {
        let md = `# ${this.prompt || 'Presentation'}\n\n`
        this.slides.forEach((s, i) => {
          md += `## Slide ${i + 1}: ${s.title || ''}\n\n`
          if (Array.isArray(s.content)) s.content.forEach(c => { const t = typeof c === 'object' ? c.text : c; md += `- ${t}\n` })
          else if (s.content) md += `${s.content}\n`
          if (s.notes) md += `\n*Notes: ${s.notes}*\n`
          md += '\n---\n\n'
        })
        this.download(new Blob([md], { type: 'text/markdown' }), 'presentation.md')
        this.toastMsg('Markdown exported!')
      } else {
        this.toastMsg(`${fmt.toUpperCase()} export — backend integration needed`, '#ff9f0a')
      }
    },
    download(blob, name) {
      const url = URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url; a.download = name
      document.body.appendChild(a); a.click()
      setTimeout(() => { document.body.removeChild(a); URL.revokeObjectURL(url) }, 100)
    },

    openPresentation(id) {
      this.$router.push({ name: 'App', query: { presentation: id } })
    },
    deletePresentation(id) {
      try {
        const data = JSON.parse(localStorage.getItem('slidesagent_presentations') || '[]')
        const filtered = data.filter(d => d.id !== id)
        localStorage.setItem('slidesagent_presentations', JSON.stringify(filtered))
        this.landingKey++; this.toastMsg('Presentation deleted')
      } catch {}
    },
    savePresentation() {
      try {
        const data = JSON.parse(localStorage.getItem('slidesagent_presentations') || '[]')
        const existing = data.findIndex(d => d.id === this.presentationId)
        const entry = {
          id: this.presentationId || this.genId(),
          title: this.prompt?.slice(0, 50) || 'Untitled',
          slideCount: this.slides.length,
          date: new Date().toLocaleDateString(),
          themeBg: themeColors[this.theme]?.bg,
          prompt: this.prompt,
          slides: this.slides,
          theme: this.theme,
          mode: this.mode,
        }
        this.presentationId = entry.id
        if (existing >= 0) data[existing] = entry
        else data.unshift(entry)
        localStorage.setItem('slidesagent_presentations', JSON.stringify(data))
      } catch {}
      this.landingKey++
    },
    checkTokenOnFocus() {
      if (!authState.isAuthenticated) return
      api.get('/api/auth/me').catch(() => {
        authState.logout()
        this.goToLanding()
        this.$router.push({ name: 'Welcome' })
      })
    },
    handleLogout() {
      this.userMenuOpen = false
      authState.logout()
      this.goToLanding()
      this.$router.push({ name: 'Welcome' })
    },
    checkPresentation() {
      const pid = this.$route.query.presentation
      if (!pid) return
      try {
        const data = JSON.parse(localStorage.getItem('slidesagent_presentations') || '[]')
        const doc = data.find(d => d.id === pid)
        if (!doc) return
        this.presentationId = doc.id
        this.slides = doc.slides || []
        this.theme = doc.theme || 'corporate-blue'
        this.mode = doc.mode || 'professional'
        this.prompt = doc.prompt || ''
        if (this.slides.length) {
          this.workspaceActive = true
          this.currentSlideIndex = 0
        }
      } catch {}
    },
  },
  mounted() {
    this.checkPresentation()
    this.loadPresentations()
    this.checkTokenOnFocus()
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') this.checkTokenOnFocus()
    })
    document.addEventListener('click', (e) => {
      if (this.exportOpen && !this.$refs.exportWrap?.contains(e.target)) this.exportOpen = false
      if (this.userMenuOpen && !this.$refs.userMenu?.contains(e.target) && !this.$refs.wsUserMenu?.contains(e.target)) this.userMenuOpen = false
    })
  },
  watch: {
    '$route.query': {
      handler(q) {
        if (q.presentation) this.checkPresentation()
      },
      immediate: true,
    },
    currentSlide: {
      handler(nv, ov) {
        // Only update when switching to a different slide (by index or id)
        if (nv === ov || (nv && ov && nv.id === ov.id)) return
        this.$nextTick(() => {
          const slide = this.currentSlide
          if (this.$refs.slideTitle && slide) {
            this.$refs.slideTitle.innerText = slide.title || 'Untitled'
          }
          if (this.$refs.slideBody && slide) {
            this.$refs.slideBody.innerHTML = this.sanitizeHtml(slide.html) || this.renderSlideContent(slide)
          }
        })
      },
      immediate: true,
    },
  },
}
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Syne:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap');

:root {
  --bg: #000000;
  --surface: #08080a;
  --card: #101014;
  --elevated: #1a1a1e;
  --border: rgba(255,255,255,0.06);
  --border-light: rgba(255,255,255,0.09);
  --text: #F0F0F0;
  --text-muted: #9E9EA8;
  --text-dim: #6E6E7A;
  --accent: #D04423;
  --accent-hover: #E85D3A;
  --accent-glow: rgba(208,68,35,0.12);
  --green: #34c759;
  --red: #ff453a;
  --radius: 12px;
  --radius-sm: 8px;
  --font: 'Inter', system-ui, -apple-system, sans-serif;
  --font-display: 'Syne', sans-serif;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: var(--font); background: var(--bg); color: var(--text); overflow: hidden; height: 100vh; -webkit-font-smoothing: antialiased; }

/* Toast */
.toast { position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%) translateY(16px); padding: 10px 22px; border-radius: 999px; color: #fff; font-size: 13px; font-weight: 500; z-index: 9999; opacity: 0; transition: all 0.35s cubic-bezier(0.16,1,0.3,1); pointer-events: none; backdrop-filter: blur(12px); box-shadow: 0 8px 32px rgba(0,0,0,0.3); }
.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

/* Landing shell */
.landing { height: 100vh; overflow-y: auto; display: flex; flex-direction: column; }
.lp-header { display: flex; align-items: center; padding: 16px 32px; border-bottom: 1px solid var(--border); background: rgba(6,6,8,0.85); backdrop-filter: blur(20px); position: sticky; top: 0; z-index: 10; flex-shrink: 0; }
.lp-logo { display: flex; align-items: center; gap: 10px; font-family: var(--font-display); font-weight: 700; font-size: 17px; letter-spacing: -0.3px; color: var(--text); }
.lp-logo svg { color: var(--accent); }
.lp-header-right { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.lp-h-link { font-size: 13px; color: var(--text-muted); text-decoration: none; transition: color 0.15s; }
.lp-h-link:hover { color: var(--accent); }
.lp-h-btn { padding: 6px 16px; border-radius: 999px; background: var(--accent); color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.2s; }
.lp-h-btn:hover { background: var(--accent-hover); }
.user-menu { position: relative; }
.user-trigger { display: flex; align-items: center; gap: 6px; padding: 4px 8px 4px 4px; border-radius: 999px; border: 1px solid var(--border); background: transparent; cursor: pointer; transition: all 0.15s; font-family: var(--font); }
.user-trigger:hover { border-color: var(--accent); }
.user-avatar { width: 24px; height: 24px; border-radius: 50%; background: var(--accent); color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.user-name { font-size: 12px; color: var(--text); font-weight: 500; }
.user-plan { font-size: 9px; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.3px; background: rgba(255,255,255,0.04); padding: 1px 6px; border-radius: 4px; }
.user-dropdown { position: absolute; top: 100%; right: 0; margin-top: 6px; background: var(--elevated); border: 1px solid var(--border-light); border-radius: var(--radius); box-shadow: 0 12px 40px rgba(0,0,0,0.4); min-width: 220px; z-index: 100; padding: 4px; backdrop-filter: blur(20px); }
.ud-user { padding: 10px 12px 6px; }
.ud-name { display: block; font-size: 13px; font-weight: 600; }
.ud-email { display: block; font-size: 11px; color: var(--text-dim); margin-top: 1px; }
.ud-usage { padding: 8px 12px 6px; }
.ud-u-label { font-size: 10px; color: var(--text-dim); margin-bottom: 4px; }
.ud-u-bar { height: 4px; background: rgba(255,255,255,0.06); border-radius: 999px; overflow: hidden; margin-bottom: 3px; }
.ud-u-fill { height: 100%; border-radius: 999px; background: var(--accent); transition: width 0.3s; }
.ud-u-text { font-size: 10px; color: var(--text-muted); }
.ud-item { display: flex; align-items: center; width: 100%; padding: 8px 12px; border: none; background: none; font-size: 12px; text-align: left; cursor: pointer; border-radius: 6px; color: var(--text); text-decoration: none; transition: background 0.15s; font-family: var(--font); }
.ud-item:hover { background: rgba(255,255,255,0.04); }
.ud-logout { color: var(--red); }
.ud-divider { height: 1px; background: var(--border); margin: 3px 0; }

/* Slide toolbar — floating bar above canvas */
.slide-toolbar-wrap { flex-shrink: 0; position: sticky; top: 0; z-index: 25; padding: 10px 16px 4px; }
.slide-toolbar { display: flex; align-items: center; padding: 4px 9px; background: rgba(16,16,22,0.92); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; box-shadow: 0 4px 24px rgba(0,0,0,0.35), 0 0 0 1px rgba(167,139,250,0.04); max-width: fit-content; margin: 0 auto; }
.slide-toolbar .tb-scroll { overflow-x: auto; overflow-y: hidden; min-width: 0; }
.slide-toolbar .tb-scroll::-webkit-scrollbar { height: 2px; }
.slide-toolbar .tb-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 2px; }
.slide-toolbar .tb-row { display: flex; align-items: center; gap: 2px; flex-shrink: 0; }
.slide-toolbar .tb-divider { width: 1px; height: 22px; background: rgba(255,255,255,0.06); margin: 0 5px; flex-shrink: 0; }
.slide-toolbar .tb-btn { background: none; border: none; color: var(--text-muted); width: 36px; height: 34px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 15px; transition: all 0.15s cubic-bezier(0.16,1,0.3,1); flex-shrink: 0; font-family: inherit; position: relative; }
.slide-toolbar .tb-btn:hover { background: rgba(255,255,255,0.07); color: var(--text); transform: scale(1.04); }
.slide-toolbar .tb-btn:active { transform: scale(0.95); }
.slide-toolbar .tb-btn.active { background: rgba(167,139,250,0.14); color: var(--accent); box-shadow: inset 0 0 0 1px rgba(167,139,250,0.15); }
.slide-toolbar .tb-select { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px; color: var(--text-muted); font-size: 12px; padding: 2px 20px 2px 8px; cursor: pointer; outline: none; font-family: var(--font); height: 30px; appearance: none; -webkit-appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%278%27 height=%275%27%3E%3Cpath d=%27M0 0l4 5 4-5z%27 fill=%27%238e8e93%27/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 6px center; background-size: 7px 4px; min-width: 60px; transition: all 0.15s; }
.slide-toolbar .tb-select:hover { border-color: rgba(255,255,255,0.12); color: var(--text); }
.slide-toolbar .tb-select:focus { border-color: rgba(167,139,250,0.35); box-shadow: 0 0 0 2px rgba(167,139,250,0.08); }
.slide-toolbar .tb-select.tb-size { min-width: 48px; }
.slide-toolbar .tb-color-wrap { display: flex; align-items: center; gap: 3px; cursor: pointer; padding: 3px 6px; border-radius: 8px; transition: all 0.12s; }
.slide-toolbar .tb-color-wrap:hover { background: rgba(255,255,255,0.05); }
.slide-toolbar .tb-color-label { font-size: 15px; font-weight: 700; color: var(--text-muted); line-height: 1; }
.slide-toolbar .tb-color { width: 18px; height: 18px; border: none; border-radius: 4px; cursor: pointer; padding: 0; background: none; }
.slide-toolbar .tb-color::-webkit-color-swatch-wrapper { padding: 0; }
.slide-toolbar .tb-color::-webkit-color-swatch { border: 1px solid rgba(255,255,255,0.12); border-radius: 3px; }
.slide-toolbar .tb-al-label { font-size: 9px; font-weight: 700; margin-left: 1px; opacity: 0.55; }

/* Workspace */
.workspace { height: 100vh; display: flex; flex-direction: column; background: var(--bg); }
.ws-header { display: flex; justify-content: space-between; align-items: center; padding: 10px 18px; background: rgba(7,7,10,0.85); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); flex-shrink: 0; position: relative; z-index: 20; }
.ws-header-left { display: flex; align-items: center; gap: 10px; }
.ws-header-divider { width: 1px; height: 20px; background: var(--border-light); }
.ws-back-btn { background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 4px; border-radius: 6px; display: flex; transition: all 0.2s; }
.ws-back-btn:hover { color: var(--accent); }
.ws-title { font-family: var(--font-display); font-weight: 700; font-size: 15px; letter-spacing: -0.2px; }
.ws-header-center { display: flex; align-items: center; }
.ws-slide-counter { font-size: 14px; font-weight: 600; color: var(--accent); letter-spacing: 0.5px; }
.ws-header-right { display: flex; align-items: center; gap: 10px; }
.ws-zoom { display: flex; align-items: center; gap: 4px; font-size: 12px; color: var(--text-dim); }
.ws-zoom button { background: none; border: 1px solid var(--border); border-radius: 6px; padding: 2px 7px; cursor: pointer; color: var(--text-muted); font-size: 13px; transition: all 0.2s cubic-bezier(0.16,1,0.3,1); }
.ws-zoom button:hover { border-color: var(--accent); color: var(--accent); }
.ws-zoom button:active { transform: scale(0.92); }
.ws-zoom span { min-width: 36px; text-align: center; }
.export-wrap { position: relative; }
.export-trigger { padding: 5px 12px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: transparent; font-size: 12px; font-weight: 500; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; gap: 6px; transition: all 0.2s cubic-bezier(0.16,1,0.3,1); font-family: var(--font); }
.export-trigger:hover { border-color: var(--accent); color: var(--accent); }
.export-trigger:active { transform: scale(0.97); }
.export-menu { position: absolute; top: 100%; right: 0; margin-top: 6px; background: var(--elevated); border: 1px solid var(--border-light); border-radius: var(--radius); box-shadow: 0 12px 40px rgba(0,0,0,0.4); min-width: 170px; z-index: 100; padding: 4px; backdrop-filter: blur(20px); }
.em-item { display: flex; justify-content: space-between; align-items: center; width: 100%; padding: 8px 12px; border: none; background: none; font-size: 12px; text-align: left; cursor: pointer; border-radius: 6px; color: var(--text); transition: background 0.15s; font-family: var(--font); }
.em-item:hover { background: rgba(255,255,255,0.04); }
.em-divider { height: 1px; background: var(--border); margin: 3px 0; }

.ws-body { display: flex; flex: 1; overflow: hidden; }

/* Chat panel */
.chat-panel { width: 360px; border-right: 1px solid var(--border); background: var(--surface); display: flex; flex-direction: column; flex-shrink: 0; }
.chat-header { padding: 14px 16px; border-bottom: 1px solid var(--border); }
.chat-header-left { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--text-muted); }
.chat-header-left svg { color: var(--accent); }
.chat-messages { flex: 1; overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px; min-height: 0; }
.chat-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 32px 20px; text-align: center; color: var(--text-dim); font-size: 12px; line-height: 1.5; margin-top: auto; }
.chat-empty svg { opacity: 0.25; }
.msg { display: flex; gap: 8px; align-items: flex-start; }
.msg.user { flex-direction: row-reverse; }
.msg-icon { width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; flex-shrink: 0; }
.msg.user .msg-icon { background: var(--accent); color: #fff; }
.msg.agent .msg-icon { background: rgba(255,255,255,0.06); color: var(--text-muted); border: 1px solid var(--border); }
.msg-content { padding: 8px 12px; border-radius: 8px; font-size: 12px; line-height: 1.5; max-width: 240px; color: var(--text); background: rgba(255,255,255,0.04); }
.msg.user .msg-content { background: var(--accent); color: #fff; }
.loading-dots span { animation: dotPulse 1.4s infinite; opacity: 0; font-size: 18px; line-height: 0.5; }
.loading-dots span:nth-child(2) { animation-delay: 0.2s; }
.loading-dots span:nth-child(3) { animation-delay: 0.4s; }
@keyframes dotPulse { 0%,60%,100% { opacity: 0; } 30% { opacity: 1; } }
.chat-input-area { border-top: 1px solid var(--border); padding: 10px 12px 24px; display: flex; flex-direction: column; gap: 6px; }
.ci-row { display: flex; gap: 6px; width: 100%; align-items: flex-end; }
.chat-input-area textarea { flex: 1; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 8px 10px; font-size: 12px; font-family: var(--font); resize: none; outline: none; background: var(--card); color: var(--text); max-height: 120px; transition: border-color 0.2s; }
.chat-input-area textarea:focus { border-color: rgba(167,139,250,0.3); }
.chat-input-area textarea::placeholder { color: var(--text-dim); }
.chat-send-btn { width: 34px; height: 34px; border-radius: var(--radius-sm); border: none; background: var(--accent); color: #fff; cursor: pointer; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.2s cubic-bezier(0.16,1,0.3,1); }
.chat-send-btn:hover { background: var(--accent-hover); }
.chat-send-btn:active { transform: scale(0.92); }
.chat-send-btn:disabled { opacity: 0.3; cursor: not-allowed; transform: none; }

/* Editor panel */
.editor-panel { flex: 1; overflow: auto; background: var(--bg); position: relative; display: flex; flex-direction: column; }
.loading-bar { position: absolute; top: 0; left: 0; right: 0; height: 2px; z-index: 10; overflow: hidden; background: rgba(255,255,255,0.04); }
.loading-bar-inner { height: 100%; background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: loadBar 1.5s ease-in-out infinite; width: 40%; }
@keyframes loadBar { 0% { transform: translateX(-100%); } 100% { transform: translateX(350%); } }

.editor-empty { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; color: var(--text-dim); font-size: 14px; }
.editor-content { flex: 1; display: flex; flex-direction: column; align-items: center; padding: 24px; min-height: 0; }
.slide-canvas-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; width: 100%; overflow: hidden; }
.slide-canvas { width: 720px; height: 405px; border-radius: 12px; padding: 32px 40px; position: relative; box-shadow: 0 4px 40px rgba(0,0,0,0.3), 0 0 0 1px rgba(255,255,255,0.06); transform-origin: center center; transition: transform 0.2s ease; display: flex; flex-direction: column; overflow: hidden; }
.sc-slide-num { position: absolute; top: 12px; right: 16px; font-size: 11px; font-weight: 700; opacity: 0.3; letter-spacing: 1px; }
.sc-title { font-family: var(--font-display); font-size: 22px; font-weight: 700; margin-bottom: 16px; letter-spacing: -0.5px; line-height: 1.2; outline: none; }
.sc-body { flex: 1; font-size: 14px; line-height: 1.6; text-align: var(--slide-align, inherit); outline: none; }
.sc-body ul { padding-left: 20px; list-style: disc; }
.sc-body ul li { margin-bottom: 6px; opacity: 0.9; }
.sc-body p { margin-bottom: 8px; opacity: 0.9; }
.sc-body .sc-image { margin: 8px 0; text-align: center; }
.sc-body .sc-image img { max-width: 90%; max-height: 200px; border-radius: 8px; object-fit: contain; box-shadow: 0 2px 12px rgba(0,0,0,0.3); }
.sc-body .sc-image-caption { display: block; font-size: 10px; opacity: 0.5; margin-top: 4px; }
.sc-notes { position: absolute; bottom: 12px; left: 16px; right: 16px; font-size: 10px; opacity: 0.5; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.slide-thumbnails { display: flex; gap: 6px; padding: 10px 20px; background: var(--surface); border-top: 1px solid var(--border); overflow-x: auto; flex-shrink: 0; width: 100%; justify-content: center; }
.st-item { display: flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border); background: transparent; cursor: pointer; transition: all 0.15s; font-family: var(--font); flex-shrink: 0; }
.st-item:hover { border-color: var(--accent); background: rgba(167,139,250,0.06); }
.st-item.active { border-color: var(--accent); background: var(--accent-glow); }
.st-num { width: 22px; height: 22px; border-radius: 50%; background: rgba(255,255,255,0.06); display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: var(--text-muted); }
.st-item.active .st-num { background: var(--accent); color: #fff; }
.st-title { font-size: 11px; color: var(--text-muted); max-width: 100px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.st-item.active .st-title { color: var(--accent); }

/* Animations */
@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(12px); }
  to   { opacity: 1; transform: translateY(0); }
}
@keyframes fadeIn {
  from { opacity: 0; }
  to   { opacity: 1; }
}
@keyframes slideInLeft {
  from { opacity: 0; transform: translateX(-12px); }
  to   { opacity: 1; transform: translateX(0); }
}
@keyframes slideInRight {
  from { opacity: 0; transform: translateX(12px); }
  to   { opacity: 1; transform: translateX(0); }
}

.page-enter-active { animation: fadeIn 0.35s cubic-bezier(0.16,1,0.3,1); }
.page-leave-active { animation: fadeIn 0.2s reverse cubic-bezier(0.16,1,0.3,1); }
.menu-enter-active { animation: fadeInUp 0.2s cubic-bezier(0.16,1,0.3,1); }
.menu-leave-active { animation: fadeIn 0.15s reverse; }
.fade-enter-active { animation: fadeIn 0.25s ease; }
.fade-leave-active { animation: fadeIn 0.15s reverse; }
.msg-enter-active { animation: slideInLeft 0.35s cubic-bezier(0.16,1,0.3,1); }
.msg-enter-active.msg.user { animation-name: slideInRight; }
.msg-move { transition: transform 0.3s ease; }
.msg-leave-active { display: none; }

/* ─── Generating Overlay ─── */
.generating-overlay {
  position: absolute;
  inset: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg);
  overflow: hidden;
  animation: fadeIn 0.3s ease-out;
}
.gen-bg { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
.gen-bg-orb {
  position: absolute; border-radius: 50%; filter: blur(120px); opacity: 0.25;
  animation: float 10s ease-in-out infinite;
}
.gen-bg-orb.orb-1 {
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(208,68,35,0.3), transparent 70%);
  top: 10%; right: 5%;
}
.gen-bg-orb.orb-2 {
  width: 350px; height: 350px;
  background: radial-gradient(circle, rgba(208,68,35,0.2), transparent 70%);
  bottom: 10%; left: 5%;
  animation-delay: -5s;
}
.gen-content {
  position: relative; z-index: 1; display: flex; flex-direction: column;
  align-items: center; text-align: center; animation: fadeInUp 0.5s ease-out;
}
.gen-icon-wrap {
  position: relative; width: 80px; height: 80px;
  display: flex; align-items: center; justify-content: center; margin-bottom: 24px;
}
.gen-icon-ring {
  position: absolute; inset: 0; border-radius: 50%;
  border: 2px solid transparent;
  border-top-color: var(--accent);
  border-right-color: rgba(208,68,35,0.3);
  animation: spin 1.8s cubic-bezier(0.5, 0, 0.5, 1) infinite;
}
.gen-icon-ring-2 {
  inset: 8px;
  border-top-color: rgba(208,68,35,0.5);
  border-right-color: transparent;
  border-bottom-color: var(--accent);
  animation-direction: reverse;
  animation-duration: 2.4s;
}
.gen-icon {
  width: 48px; height: 48px; border-radius: 14px;
  background: linear-gradient(135deg, rgba(208,68,35,0.15), rgba(208,68,35,0.04));
  display: flex; align-items: center; justify-content: center;
  color: var(--accent); z-index: 1;
  animation: genPulse 2s ease-in-out infinite;
}
@keyframes genPulse {
  0%, 100% { box-shadow: 0 0 0 0 rgba(208,68,35,0.2); }
  50% { box-shadow: 0 0 0 12px rgba(208,68,35,0); }
}
.gen-title {
  font-family: var(--font-display); font-size: 18px; font-weight: 700;
  margin-bottom: 8px; letter-spacing: -0.3px;
}
.gen-status {
  font-size: 13px; color: var(--text-muted); margin-bottom: 20px;
  min-height: 20px; transition: opacity 0.2s; animation: fadeIn 0.3s ease-out;
}
.gen-progress {
  display: flex; align-items: center; gap: 12px; width: 240px;
}
.gen-progress-bar {
  flex: 1; height: 4px; border-radius: 999px;
  background: rgba(255,255,255,0.06); overflow: hidden;
}
.gen-progress-fill {
  height: 100%; border-radius: 999px;
  background: linear-gradient(90deg, var(--accent), #f06040);
  transition: width 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.gen-progress-label {
  font-size: 11px; color: var(--accent); font-weight: 600;
  font-family: 'SF Mono', monospace; min-width: 32px; text-align: right;
}
.gen-hint { font-size: 11px; color: var(--text-dim); margin-top: 16px; }
</style>
