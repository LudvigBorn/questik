import api from './client'

export interface AspectReward {
  aspect: string
  xp: number
  coins: number
}

export interface Quest {
  id: number
  direction_id: number
  title: string
  description: string
  tip?: string
  type: 'DAILY' | 'WEEKLY' | 'CHALLENGE'
  difficulty: 'EASY' | 'MEDIUM' | 'HARD' | 'EPIC'
  proof_type: 'CHECKBOX' | 'PHOTO' | 'TEXT_REPORT' | 'TIMER'
  aspect_rewards: AspectReward[]
  deadline?: string
  status: 'QUEUED' | 'ACTIVE' | 'COMPLETED' | 'FAILED'
  direction?: { name: string; icon: string }
}

export const questsApi = {
  active: () => api.get<{ quests: Quest[] }>('/quests/active').then((r) => r.data),

  complete: (id: number, data: { proof_type: string; proof_data?: unknown }) =>
    api.post(`/quests/${id}/complete`, data).then((r) => r.data),

  reroll: (id: number) => api.post(`/quests/${id}/reroll`).then((r) => r.data),

  generate: () => api.post('/quests/generate').then((r) => r.data),
}
