import axios from 'axios'
import { authState } from '../store/auth.js'
import { createApiLogger, logger } from '@shared/logger.js'

const BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000'
const SLIDES_BACKEND_URL = import.meta.env.VITE_SLIDES_BACKEND_URL || 'http://localhost:8003'

const api = axios.create({
  baseURL: BASE_URL,
  withCredentials: true,
})

const agentApi = axios.create({
  baseURL: SLIDES_BACKEND_URL,
  withCredentials: true,
})

createApiLogger('SlidesAgent', api)
createApiLogger('SlidesAgent', agentApi)

function authInterceptor(config) {
  if (authState.token) {
    config.headers.Authorization = `Bearer ${authState.token}`
  }
  return config
}

function authErrorHandler(err) {
  if (err.response?.status === 401) {
    logger.warn('SlidesAgent', '401 detected, logging out')
    authState.logout()
    window.location.href = '/login'
  }
  return Promise.reject(err)
}

api.interceptors.request.use(authInterceptor)
api.interceptors.response.use((res) => res, authErrorHandler)

agentApi.interceptors.request.use(authInterceptor)
agentApi.interceptors.response.use((res) => res, authErrorHandler)

export function authAPI() {
  const base = `${BASE_URL}/api/auth`
  return {
    login(email, password) {
      return axios.post(`${base}/login`, { email, password })
    },
    register(name, email, password) {
      return axios.post(`${base}/register`, { name, email, password })
    },
    forgotPassword(email) {
      return axios.post(`${base}/forgot-password`, { email })
    },
    resetPassword(token, password) {
      return axios.post(`${base}/reset-password`, { token, password })
    },
    me() {
      return api.get(`${base}/me`)
    },
  }
}

export function billingAPI() {
  const base = `${BASE_URL}/billing`
  return {
    getSubscription() {
      return api.get(`${base}/subscription`)
    },
    getUsage() {
      return api.get(`${base}/usage`)
    },
    getPlans() {
      return api.get(`${BASE_URL}/plans`)
    },
    createPortalSession() {
      return api.post(`${base}/portal`)
    },
  }
}

export function difyAPI() {
  return {
    generateSlides(topic, mode, slideCount, theme, researchContext, conversationId) {
      return agentApi.post('/api/generate', { topic, mode, slide_count: slideCount, theme, research_context: researchContext, conversation_id: conversationId })
    },
    generateOutline(topic, mode, slideCount, guideAnswers, conversationId) {
      return agentApi.post('/api/outline', { topic, mode, slide_count: slideCount, guide_answers: guideAnswers, conversation_id: conversationId })
    },
    refineDeck(projectTitle, slides, userMessage, conversationId) {
      return agentApi.post('/api/refine', { project_title: projectTitle, slides, user_message: userMessage, conversation_id: conversationId })
    },
    refineSlide(projectTitle, slideTitle, slideContent, userMessage, conversationId) {
      return agentApi.post('/api/refine-slide', { project_title: projectTitle, slide_title: slideTitle, slide_content: slideContent, user_message: userMessage, conversation_id: conversationId })
    },
    generateGuideQuestions(topic, audience, purpose, conversationId) {
      return agentApi.post('/api/guide-questions', { topic, audience: audience || '', purpose: purpose || '', conversation_id: conversationId })
    },
    webResearch(topic, conversationId) {
      return agentApi.post('/api/research', { topic, conversation_id: conversationId })
    },
  }
}

export { agentApi }
export default api
