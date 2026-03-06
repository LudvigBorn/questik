import { useState } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import api from '../api/client'
import clsx from 'clsx'

const DIFFICULTY_STYLES: Record<string, string> = {
  EASY:   'badge-easy',
  MEDIUM: 'badge-medium',
  HARD:   'badge-hard',
  EPIC:   'badge-epic',
}

export default function CirclePage() {
  const [tab, setTab]           = useState<'quests' | 'members'>('quests')
  const [showCreate, setShowCreate] = useState(false)
  const [showJoin, setShowJoin]     = useState(false)
  const [circleName, setCircleName] = useState('')
  const [inviteCode, setInviteCode] = useState('')
  const queryClient = useQueryClient()

  const { data: circleData } = useQuery({
    queryKey: ['circle'],
    queryFn: () => api.get('/circle').then((r) => r.data),
    refetchInterval: 20_000,
  })

  const { data: questsData } = useQuery({
    queryKey: ['circle', 'quests'],
    queryFn: () => api.get('/circle/quests').then((r) => r.data),
    enabled: !!circleData?.circle,
    refetchInterval: 15_000,
  })

  const createMutation = useMutation({
    mutationFn: () => api.post('/circle', { name: circleName }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['circle'] }),
  })

  const joinMutation = useMutation({
    mutationFn: () => api.post('/circle/join', { invite_code: inviteCode }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['circle'] }),
  })

  const joinQuestMutation = useMutation({
    mutationFn: (id: number) => api.post(`/circle/quests/${id}/join`),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['circle', 'quests'] }),
  })

  const completeQuestMutation = useMutation({
    mutationFn: (id: number) => api.post(`/circle/quests/${id}/complete`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['circle', 'quests'] })
      queryClient.invalidateQueries({ queryKey: ['character'] })
    },
  })

  // No circle state
  if (!circleData?.circle) {
    return (
      <div className="px-4 py-5">
        <h1 className="text-xl font-bold mb-5">Круг</h1>
        <div className="card text-center py-8 mb-4">
          <p className="text-3xl mb-3">👥</p>
          <p className="font-semibold text-gray-300">Ты пока не в круге</p>
          <p className="text-sm text-gray-500 mt-1">Создай свой или присоединись по коду</p>
        </div>

        <div className="grid grid-cols-2 gap-3 mb-4">
          <button onClick={() => { setShowCreate(true); setShowJoin(false) }} className="btn-primary py-3">
            + Создать
          </button>
          <button onClick={() => { setShowJoin(true); setShowCreate(false) }} className="btn-secondary py-3">
            Войти по коду
          </button>
        </div>

        {showCreate && (
          <div className="card space-y-3">
            <input
              type="text"
              placeholder="Название круга"
              value={circleName}
              onChange={(e) => setCircleName(e.target.value)}
              className="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500"
            />
            <button
              onClick={() => createMutation.mutate()}
              disabled={!circleName.trim() || createMutation.isPending}
              className="btn-primary w-full"
            >
              {createMutation.isPending ? 'Создаём...' : 'Создать круг'}
            </button>
          </div>
        )}

        {showJoin && (
          <div className="card space-y-3">
            <input
              type="text"
              placeholder="Код приглашения (8 символов)"
              value={inviteCode}
              onChange={(e) => setInviteCode(e.target.value.toUpperCase())}
              maxLength={8}
              className="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 tracking-widest font-mono"
            />
            <button
              onClick={() => joinMutation.mutate()}
              disabled={inviteCode.length !== 8 || joinMutation.isPending}
              className="btn-primary w-full"
            >
              {joinMutation.isPending ? 'Входим...' : 'Вступить'}
            </button>
          </div>
        )}
      </div>
    )
  }

  const circle  = circleData.circle
  const members = circleData.members ?? []
  const goal    = circleData.weekly_goal

  return (
    <div className="px-4 py-5">
      {/* Header */}
      <div className="flex items-center justify-between mb-2">
        <h1 className="text-xl font-bold">{circle.name}</h1>
        <div className="bg-gray-900 px-3 py-1 rounded-xl">
          <p className="text-xs text-gray-500">Код</p>
          <p className="text-sm font-mono font-bold tracking-widest">{circle.invite_code}</p>
        </div>
      </div>

      {/* Weekly goal */}
      {goal && (
        <div className="card mb-4">
          <div className="flex justify-between text-sm mb-2">
            <span className="text-gray-400">Цель недели</span>
            <span className="font-semibold">{goal.completed_count}/{goal.target_count}</span>
          </div>
          <div className="h-2 bg-gray-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-brand-500 rounded-full transition-all"
              style={{ width: `${Math.min(100, (goal.completed_count / goal.target_count) * 100)}%` }}
            />
          </div>
          {goal.status === 'COMPLETED' && (
            <p className="text-xs text-green-400 mt-2 text-center">🎉 Цель выполнена! +{goal.bonus_coins}💰 всем</p>
          )}
        </div>
      )}

      {/* Tabs */}
      <div className="flex bg-gray-900 rounded-xl p-1 mb-4">
        {(['quests', 'members'] as const).map((t) => (
          <button
            key={t}
            onClick={() => setTab(t)}
            className={clsx('flex-1 py-2 rounded-lg text-sm font-medium transition-all', tab === t ? 'bg-brand-600 text-white' : 'text-gray-400')}
          >
            {t === 'quests' ? '⚔️ Квесты' : '👥 Участники'}
          </button>
        ))}
      </div>

      {/* Quests tab */}
      {tab === 'quests' && (
        <div className="space-y-3">
          {questsData?.quests.map((q: any) => (
            <div key={q.id} className="card">
              <div className="flex items-start justify-between gap-2 mb-2">
                <span className={clsx('text-xs px-2 py-0.5 rounded-full font-medium', DIFFICULTY_STYLES[q.difficulty])}>
                  {q.difficulty}
                </span>
                <span className="text-xs text-gray-500">{q.type}</span>
              </div>
              <h3 className="font-semibold text-white mb-1">{q.title}</h3>
              <p className="text-sm text-gray-400 mb-3">{q.description}</p>

              {/* Participants */}
              {q.participant_count > 0 && (
                <p className="text-xs text-gray-500 mb-2">
                  Выполняют: {q.participant_count} чел.
                </p>
              )}

              {/* Actions */}
              {q.has_completed ? (
                <div className="text-center py-2 text-green-400 text-sm font-medium">✅ Выполнено</div>
              ) : q.has_joined ? (
                <button
                  onClick={() => completeQuestMutation.mutate(q.id)}
                  disabled={completeQuestMutation.isPending}
                  className="btn-primary w-full py-2 text-sm"
                >
                  Выполнить ✓
                </button>
              ) : (
                <button
                  onClick={() => joinQuestMutation.mutate(q.id)}
                  disabled={joinQuestMutation.isPending}
                  className="btn-secondary w-full py-2 text-sm"
                >
                  Присоединиться
                </button>
              )}
            </div>
          ))}
          {!questsData?.quests.length && (
            <div className="card text-center py-8 text-gray-500">
              <p className="text-2xl mb-2">⏳</p>
              <p className="text-sm">Квесты обновляются каждое воскресенье</p>
            </div>
          )}
        </div>
      )}

      {/* Members tab */}
      {tab === 'members' && (
        <div className="space-y-3">
          {members.map((m: any) => (
            <div key={m.user_id} className="card flex items-center gap-3">
              <div className={clsx('w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center text-lg', m.is_online && 'ring-2 ring-green-500')}>
                {m.avatar === 'default' ? '👤' : m.avatar}
              </div>
              <div className="flex-1">
                <div className="flex items-center gap-2">
                  <p className="font-semibold">{m.name}</p>
                  {m.role === 'LEADER' && <span className="text-xs text-gold-400">👑</span>}
                  {m.is_online && <span className="text-xs text-green-400">● online</span>}
                </div>
                <p className="text-xs text-gray-500">Lv.{m.level} · {m.weekly_score} квестов на этой неделе</p>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
