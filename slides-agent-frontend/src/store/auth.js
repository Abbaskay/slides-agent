import { createAuthStore } from '@shared/auth.js'

export const authState = createAuthStore('slidesagent_auth', { withBilling: true })
