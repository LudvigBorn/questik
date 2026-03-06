import { Outlet, NavLink } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import api from '../api/client'
import clsx from 'clsx'

const navItems = [
  { to: '/',       label: 'Главная', icon: '🏠' },
  { to: '/quests', label: 'Квесты',  icon: '⚔️' },
  { to: '/vows',   label: 'Обеты',   icon: '🔥' },
  { to: '/circle', label: 'Круг',    icon: '👥' },
]

export default function Layout() {
  const { data } = useQuery({
    queryKey: ['character'],
    queryFn: () => api.get('/character').then((r) => r.data.character),
    staleTime: 1000 * 30,
  })

  return (
    <div className="min-h-screen bg-gray-950 flex flex-col max-w-md mx-auto">
      {/* Top bar */}
      {data && (
        <div className="sticky top-0 z-10 bg-gray-950/90 backdrop-blur px-4 py-3 border-b border-gray-800">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-full bg-brand-600 flex items-center justify-center text-sm font-bold">
                {data.level}
              </div>
              <div>
                <p className="text-sm font-semibold leading-tight">{data.name}</p>
                <div className="flex items-center gap-1.5 mt-0.5">
                  <div className="h-1.5 w-24 bg-gray-800 rounded-full overflow-hidden">
                    <div
                      className="h-full bg-brand-500 rounded-full transition-all"
                      style={{ width: `${Math.min(100, (data.total_xp / data.xp_for_next_level) * 100)}%` }}
                    />
                  </div>
                  <span className="text-xs text-gray-500">{data.total_xp} XP</span>
                </div>
              </div>
            </div>
            <div className="flex items-center gap-1 bg-gray-900 px-3 py-1.5 rounded-xl">
              <span className="text-gold-400">💰</span>
              <span className="text-sm font-bold text-gold-400">{data.coins}</span>
            </div>
          </div>
        </div>
      )}

      {/* Page content */}
      <main className="flex-1 overflow-y-auto pb-24">
        <Outlet />
      </main>

      {/* Bottom nav */}
      <nav className="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-md bg-gray-900/95 backdrop-blur border-t border-gray-800">
        <div className="flex">
          {navItems.map(({ to, label, icon }) => (
            <NavLink
              key={to}
              to={to}
              end={to === '/'}
              className={({ isActive }) =>
                clsx(
                  'flex-1 flex flex-col items-center py-3 gap-0.5 text-xs transition-colors',
                  isActive ? 'text-brand-400' : 'text-gray-500 hover:text-gray-300'
                )
              }
            >
              <span className="text-xl leading-none">{icon}</span>
              {label}
            </NavLink>
          ))}
        </div>
      </nav>
    </div>
  )
}
