import { useMutation, useQueryClient } from '@tanstack/react-query'
import { motion, AnimatePresence } from 'framer-motion'
import { useState } from 'react'
import { vowsApi, type Vow } from '../api/vows'
import clsx from 'clsx'

const STATUS_INFO: Record<string, { label: string; color: string }> = {
  ACTIVE:    { label: 'Активен',   color: 'text-green-400' },
  WARNING:   { label: 'Внимание',  color: 'text-yellow-400' },
  GRACE:     { label: 'Грейс',     color: 'text-orange-400' },
  DECLINING: { label: 'Убывает',   color: 'text-red-400' },
  COMPLETED: { label: 'Выполнен',  color: 'text-brand-400' },
  ABANDONED: { label: 'Покинут',   color: 'text-gray-500' },
}

interface Props {
  vow: Vow
  compact?: boolean
}

export default function VowCard({ vow, compact }: Props) {
  const [checkinDone, setCheckinDone] = useState(false)
  const [earned, setEarned]           = useState(0)
  const queryClient                   = useQueryClient()

  const checkinMutation = useMutation({
    mutationFn: () => vowsApi.checkin(vow.id),
    onSuccess: (data) => {
      setEarned(data.coins_earned)
      setCheckinDone(true)
      queryClient.invalidateQueries({ queryKey: ['vows'] })
      queryClient.invalidateQueries({ queryKey: ['character'] })
    },
  })

  const statusInfo = STATUS_INFO[vow.status] ?? STATUS_INFO.ACTIVE

  return (
    <div className={clsx('card relative overflow-hidden', vow.status === 'WARNING' && 'border-yellow-800', vow.status === 'GRACE' && 'border-orange-800', vow.status === 'DECLINING' && 'border-red-900')}>
      {/* Checkin success overlay */}
      <AnimatePresence>
        {checkinDone && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="absolute inset-0 bg-gray-900/95 flex flex-col items-center justify-center z-10 rounded-2xl"
          >
            <p className="text-3xl mb-1">🔥</p>
            <p className="font-bold text-white">Обет выполнен!</p>
            <p className="text-gold-400 font-semibold">+{earned} 💰</p>
          </motion.div>
        )}
      </AnimatePresence>

      <div className="flex items-start justify-between gap-2">
        <div className="flex-1">
          <div className="flex items-center gap-2 mb-1">
            <span className={clsx('text-xs font-medium', statusInfo.color)}>● {statusInfo.label}</span>
            {vow.direction && (
              <span className="text-xs text-gray-500">{vow.direction.icon} {vow.direction.name}</span>
            )}
          </div>
          <h3 className="font-semibold text-white text-sm">{vow.title}</h3>
        </div>
        <div className="text-right shrink-0">
          <p className="text-lg font-bold text-white">{vow.progress}</p>
          <p className="text-xs text-gray-500">/{vow.target_days} дн</p>
        </div>
      </div>

      {/* Progress bar */}
      <div className="mt-3 mb-3">
        <div className="h-1.5 bg-gray-800 rounded-full overflow-hidden">
          <motion.div
            className={clsx('h-full rounded-full', vow.status === 'DECLINING' ? 'bg-red-500' : 'bg-brand-500')}
            initial={{ width: 0 }}
            animate={{ width: `${vow.percent}%` }}
            transition={{ duration: 0.6, ease: 'easeOut' }}
          />
        </div>
      </div>

      {!compact && (
        <div className="flex items-center justify-between text-xs text-gray-500 mb-3">
          <span>🕐 {vow.window_start} – {vow.window_end}</span>
          <span>Финал: {vow.completion_bonus} 💰</span>
        </div>
      )}

      {/* Checkin button */}
      {vow.can_checkin && !checkinDone && (
        <button
          onClick={() => checkinMutation.mutate()}
          disabled={checkinMutation.isPending}
          className="btn-primary w-full py-2.5 text-sm mt-1"
        >
          {checkinMutation.isPending ? 'Сохраняем...' : `✓ Отметить сегодня (+${vow.daily_bonus} 💰)`}
        </button>
      )}

      {/* Status warnings */}
      {vow.status === 'WARNING' && (
        <p className="text-xs text-yellow-400 mt-2 text-center">⚠️ Грейс-период начался — 2 дня до убывания</p>
      )}
      {vow.status === 'GRACE' && (
        <p className="text-xs text-orange-400 mt-2 text-center">⚠️ Последний день без потерь!</p>
      )}
      {vow.status === 'DECLINING' && (
        <p className="text-xs text-red-400 mt-2 text-center">📉 Прогресс убывает — выполни сегодня!</p>
      )}
    </div>
  )
}
