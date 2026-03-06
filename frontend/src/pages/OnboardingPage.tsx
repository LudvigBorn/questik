import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useQuery, useMutation } from '@tanstack/react-query'
import { authApi } from '../api/auth'
import { useAuthStore } from '../store/authStore'
import api from '../api/client'
import clsx from 'clsx'

const AVATARS = ['🧙', '🧝', '🦸', '🥷', '🧜', '🧚']

const CATEGORY_LABELS: Record<string, string> = {
  physical: '🏃 Физическое',
  mental: '🧠 Ментальное',
  creative: '🎨 Творческое',
  social: '🤝 Социальное',
  professional: '💼 Профессиональное',
}

interface Direction {
  id: number
  name: string
  icon: string
  category: string
  description: string
}

export default function OnboardingPage() {
  const [step, setStep]                 = useState(1)
  const [charName, setCharName]         = useState('')
  const [avatar, setAvatar]             = useState('🧙')
  const [selectedDirs, setSelectedDirs] = useState<number[]>([])
  const navigate                        = useNavigate()
  const { setOnboarded }                = useAuthStore()

  const { data: directionsData } = useQuery({
    queryKey: ['directions'],
    queryFn: () => api.get<{ directions: Direction[] }>('/directions').then((r) => r.data),
    enabled: step === 2,
  })

  const mutation = useMutation({
    mutationFn: () =>
      authApi.completeOnboarding({
        character_name: charName,
        avatar,
        direction_ids: selectedDirs,
      }),
    onSuccess: () => {
      setOnboarded()
      navigate('/', { replace: true })
    },
  })

  const toggleDirection = (id: number) => {
    setSelectedDirs((prev) =>
      prev.includes(id) ? prev.filter((d) => d !== id) : prev.length < 3 ? [...prev, id] : prev
    )
  }

  const byCategory = directionsData?.directions.reduce<Record<string, Direction[]>>((acc, d) => {
    if (!acc[d.category]) acc[d.category] = []
    acc[d.category].push(d)
    return acc
  }, {})

  return (
    <div className="min-h-screen bg-gray-950 flex flex-col items-center px-6 py-10">
      {/* Progress dots */}
      <div className="flex gap-2 mb-8">
        {[1, 2, 3].map((s) => (
          <div key={s} className={clsx('h-2 rounded-full transition-all', s === step ? 'w-8 bg-brand-500' : s < step ? 'w-2 bg-brand-700' : 'w-2 bg-gray-700')} />
        ))}
      </div>

      {/* Step 1: Character */}
      {step === 1 && (
        <div className="w-full max-w-sm animate-in fade-in">
          <h2 className="text-2xl font-bold mb-2">Создай героя</h2>
          <p className="text-gray-400 text-sm mb-8">Это твой игровой персонаж</p>

          {/* Avatar picker */}
          <div className="grid grid-cols-6 gap-2 mb-6">
            {AVATARS.map((a) => (
              <button
                key={a}
                onClick={() => setAvatar(a)}
                className={clsx(
                  'text-3xl p-2 rounded-xl transition-all',
                  avatar === a ? 'bg-brand-600 scale-110' : 'bg-gray-900 hover:bg-gray-800'
                )}
              >
                {a}
              </button>
            ))}
          </div>

          <input
            type="text"
            placeholder="Имя персонажа"
            value={charName}
            onChange={(e) => setCharName(e.target.value)}
            maxLength={30}
            className="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 transition mb-6"
          />

          <button
            onClick={() => setStep(2)}
            disabled={!charName.trim()}
            className="btn-primary w-full"
          >
            Дальше →
          </button>
        </div>
      )}

      {/* Step 2: Choose directions */}
      {step === 2 && (
        <div className="w-full max-w-sm">
          <h2 className="text-2xl font-bold mb-2">Выбери путь</h2>
          <p className="text-gray-400 text-sm mb-1">
            Выбери <span className="text-brand-400 font-semibold">2–3 направления</span> развития
          </p>
          <p className="text-gray-600 text-xs mb-6">Выбрано: {selectedDirs.length}/3</p>

          <div className="space-y-5 overflow-y-auto max-h-[60vh] pr-1">
            {byCategory && Object.entries(CATEGORY_LABELS).map(([cat, label]) => (
              byCategory[cat] ? (
                <div key={cat}>
                  <p className="text-xs text-gray-500 font-medium mb-2">{label}</p>
                  <div className="grid grid-cols-2 gap-2">
                    {byCategory[cat].map((dir) => {
                      const isSelected = selectedDirs.includes(dir.id)
                      const isDisabled = !isSelected && selectedDirs.length >= 3
                      return (
                        <button
                          key={dir.id}
                          onClick={() => toggleDirection(dir.id)}
                          disabled={isDisabled}
                          className={clsx(
                            'text-left p-3 rounded-xl border transition-all',
                            isSelected
                              ? 'bg-brand-900/50 border-brand-500 text-white'
                              : isDisabled
                              ? 'bg-gray-900/30 border-gray-800 text-gray-600 cursor-not-allowed'
                              : 'bg-gray-900 border-gray-800 text-gray-300 hover:border-gray-600'
                          )}
                        >
                          <span className="text-xl">{dir.icon}</span>
                          <p className="text-sm font-medium mt-1">{dir.name}</p>
                        </button>
                      )
                    })}
                  </div>
                </div>
              ) : null
            ))}
          </div>

          <div className="flex gap-3 mt-6">
            <button onClick={() => setStep(1)} className="btn-secondary flex-1">← Назад</button>
            <button
              onClick={() => setStep(3)}
              disabled={selectedDirs.length < 2}
              className="btn-primary flex-1"
            >
              Дальше →
            </button>
          </div>
        </div>
      )}

      {/* Step 3: Preview */}
      {step === 3 && (
        <div className="w-full max-w-sm text-center">
          <div className="text-6xl mb-4">{avatar}</div>
          <h2 className="text-2xl font-bold mb-1">{charName}</h2>
          <p className="text-gray-400 text-sm mb-6">Уровень 1 · Новичок</p>

          <div className="card mb-6 text-left">
            <p className="text-xs text-gray-500 mb-3">Твои направления</p>
            <div className="space-y-2">
              {selectedDirs.map((id) => {
                const dir = directionsData?.directions.find((d) => d.id === id)
                return dir ? (
                  <div key={id} className="flex items-center gap-2">
                    <span className="text-xl">{dir.icon}</span>
                    <span className="font-medium">{dir.name}</span>
                  </div>
                ) : null
              })}
            </div>
          </div>

          <p className="text-gray-500 text-sm mb-8">
            ИИ сгенерирует первые квесты специально для тебя
          </p>

          <button
            onClick={() => mutation.mutate()}
            disabled={mutation.isPending}
            className="btn-primary w-full text-base"
          >
            {mutation.isPending ? '⏳ Генерируем квесты...' : '⚔️ Начать приключение'}
          </button>
        </div>
      )}
    </div>
  )
}
