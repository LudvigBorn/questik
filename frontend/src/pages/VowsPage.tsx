import { useState } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { vowsApi } from '../api/vows'
import VowCard from '../components/VowCard'
import api from '../api/client'

const TARGET_OPTIONS = [
  { days: 14, label: '14 дней', bonus: 140 },
  { days: 28, label: '28 дней', bonus: 280 },
  { days: 56, label: '56 дней', bonus: 560 },
  { days: 84, label: '84 дня',  bonus: 840 },
]

export default function VowsPage() {
  const [showForm, setShowForm]   = useState(false)
  const [dirId, setDirId]         = useState<number | ''>('')
  const [title, setTitle]         = useState('')
  const [targetDays, setTargetDays] = useState(14)
  const [windowStart, setWindowStart] = useState('07:00')
  const [windowEnd, setWindowEnd]     = useState('10:00')
  const queryClient               = useQueryClient()

  const { data } = useQuery({
    queryKey: ['vows'],
    queryFn: vowsApi.list,
  })

  const { data: dirs } = useQuery({
    queryKey: ['directions', 'my'],
    queryFn: () => api.get('/directions/my').then((r) => r.data.directions),
    enabled: showForm,
  })

  const createMutation = useMutation({
    mutationFn: () =>
      vowsApi.create({
        direction_id: dirId as number,
        title,
        target_days: targetDays,
        window_start: windowStart,
        window_end: windowEnd,
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['vows'] })
      setShowForm(false)
      setTitle('')
    },
  })

  const activeVows    = data?.vows.filter((v) => ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING'].includes(v.status)) ?? []
  const completedVows = data?.vows.filter((v) => v.status === 'COMPLETED') ?? []

  return (
    <div className="px-4 py-5">
      <div className="flex items-center justify-between mb-5">
        <h1 className="text-xl font-bold">Обеты</h1>
        <button
          onClick={() => setShowForm(!showForm)}
          className="btn-primary py-2 px-4 text-sm"
        >
          {showForm ? '✕ Закрыть' : '+ Новый обет'}
        </button>
      </div>

      {/* Create form */}
      {showForm && (
        <div className="card mb-5 space-y-4">
          <h2 className="font-semibold">Новый обет</h2>

          <select
            value={dirId}
            onChange={(e) => setDirId(Number(e.target.value))}
            className="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-brand-500"
          >
            <option value="">Выбери направление</option>
            {dirs?.map((d: any) => (
              <option key={d.id} value={d.id}>{d.icon} {d.name}</option>
            ))}
          </select>

          <input
            type="text"
            placeholder="Название обета (например: Холодный душ)"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            className="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500"
          />

          {/* Duration */}
          <div>
            <p className="text-xs text-gray-500 mb-2">Длительность</p>
            <div className="grid grid-cols-4 gap-2">
              {TARGET_OPTIONS.map((opt) => (
                <button
                  key={opt.days}
                  onClick={() => setTargetDays(opt.days)}
                  className={`p-2 rounded-xl text-center text-xs transition-all ${targetDays === opt.days ? 'bg-brand-600 text-white' : 'bg-gray-800 text-gray-400 hover:bg-gray-700'}`}
                >
                  <p className="font-bold">{opt.label}</p>
                  <p className="text-gold-400">{opt.bonus}💰</p>
                </button>
              ))}
            </div>
          </div>

          {/* Time window */}
          <div>
            <p className="text-xs text-gray-500 mb-2">Временное окно выполнения</p>
            <div className="flex items-center gap-3">
              <input
                type="time"
                value={windowStart}
                onChange={(e) => setWindowStart(e.target.value)}
                className="flex-1 bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-brand-500"
              />
              <span className="text-gray-500">—</span>
              <input
                type="time"
                value={windowEnd}
                onChange={(e) => setWindowEnd(e.target.value)}
                className="flex-1 bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-brand-500"
              />
            </div>
            <p className="text-xs text-gray-600 mt-1">
              Отметить можно только в это время
            </p>
          </div>

          <button
            onClick={() => createMutation.mutate()}
            disabled={createMutation.isPending || !title.trim() || !dirId}
            className="btn-primary w-full"
          >
            {createMutation.isPending ? 'Создаём...' : '🔥 Принять обет'}
          </button>
        </div>
      )}

      {/* Active vows */}
      {activeVows.length > 0 && (
        <section className="mb-6">
          <h2 className="text-sm font-semibold text-gray-400 mb-3">Активные</h2>
          <div className="space-y-3">
            {activeVows.map((vow) => (
              <VowCard key={vow.id} vow={vow} />
            ))}
          </div>
        </section>
      )}

      {/* Empty state */}
      {activeVows.length === 0 && !showForm && (
        <div className="card text-center py-10 text-gray-500">
          <p className="text-3xl mb-3">🔥</p>
          <p className="font-medium text-gray-300">Нет активных обетов</p>
          <p className="text-sm mt-1">Обет — это привычка которую ты обещаешь выполнять каждый день</p>
        </div>
      )}

      {/* Completed vows */}
      {completedVows.length > 0 && (
        <section>
          <h2 className="text-sm font-semibold text-gray-400 mb-3">Выполненные</h2>
          <div className="space-y-3">
            {completedVows.map((vow) => (
              <VowCard key={vow.id} vow={vow} />
            ))}
          </div>
        </section>
      )}
    </div>
  )
}
