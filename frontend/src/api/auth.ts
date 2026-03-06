import api from './client'

export interface User {
  id: number
  name: string
  email: string
}

export interface AuthResponse {
  user: User
  token: string
  is_onboarded: boolean
}

export const authApi = {
  register: (data: { name: string; email: string; password: string; password_confirmation: string }) =>
    api.post<AuthResponse>('/auth/register', data).then((r) => r.data),

  login: (data: { email: string; password: string }) =>
    api.post<AuthResponse>('/auth/login', data).then((r) => r.data),

  logout: () => api.post('/auth/logout'),

  me: () => api.get<{ user: User; is_onboarded: boolean }>('/auth/me').then((r) => r.data),

  completeOnboarding: (data: {
    character_name: string
    avatar?: string
    direction_ids: number[]
  }) => api.post('/onboarding/complete', data).then((r) => r.data),
}
