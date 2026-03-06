import api from './client'

export interface Vow {
  id: number
  direction_id: number
  title: string
  target_days: number
  progress: number
  window_start: string
  window_end: string
  consecutive_misses: number
  status: 'ACTIVE' | 'WARNING' | 'GRACE' | 'DECLINING' | 'COMPLETED' | 'ABANDONED'
  daily_bonus_coins: number
  start_date: string
  percent: number
  can_checkin: boolean
  completion_bonus: number
  daily_bonus: number
  direction?: { name: string; icon: string }
}

export const vowsApi = {
  list: () => api.get<{ vows: Vow[] }>('/vows').then((r) => r.data),

  create: (data: {
    direction_id: number
    title: string
    target_days: number
    window_start: string
    window_end: string
    reminder_at?: string
  }) => api.post<{ vow: Vow }>('/vows', data).then((r) => r.data),

  checkin: (id: number) => api.post(`/vows/${id}/checkin`).then((r) => r.data),

  abandon: (id: number) => api.post(`/vows/${id}/abandon`).then((r) => r.data),

  circleMembers: (id: number) => api.get(`/vows/${id}/circle`).then((r) => r.data),
}
