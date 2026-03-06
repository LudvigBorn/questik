import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import type { User } from '../api/auth'

interface AuthState {
  user: User | null
  token: string | null
  isOnboarded: boolean
  setAuth: (user: User, token: string, isOnboarded: boolean) => void
  setOnboarded: () => void
  logout: () => void
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      user: null,
      token: null,
      isOnboarded: false,
      setAuth: (user, token, isOnboarded) => {
        localStorage.setItem('questik_token', token)
        set({ user, token, isOnboarded })
      },
      setOnboarded: () => set({ isOnboarded: true }),
      logout: () => {
        localStorage.removeItem('questik_token')
        set({ user: null, token: null, isOnboarded: false })
      },
    }),
    {
      name: 'questik-auth',
      partialize: (s) => ({ user: s.user, token: s.token, isOnboarded: s.isOnboarded }),
    }
  )
)
