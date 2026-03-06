import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { motion, AnimatePresence } from 'framer-motion'
import { questsApi, type Quest } from '../api/quests'
import clsx from 'clsx'

const DIFFICULTY_STYLES: Record<string, string> = {
  EASY:   'badge-easy',
  MEDIUM: 'badge-medium',
  HARD:   'badge-hard',
  EPIC:   'badge-epic',
}

const PROOF_LABELS: Record<string, string> = {
  CHECKBOX:    'Отметить',
  PHOTO:       'Фото',
  TEXT_REPORT: 'Отчёт',
  TIMER:       'Таймер',
}

interface Props {
  quest: Quest
}

export default function QuestCard({ quest }: Props) {
  const [showProof, setShowProof]   = useState(false)
  const [report, setReport]         = useState('')
  const [reward, setReward]         = useState<{ xp: number; coins: number } | null>(null)
  const queryClient                 = useQueryClient()

  const completeMutation = useMutation({
    mutationFn: () =>
      questsApi.complete(quest.id, {
        proof_type: quest.proof_type,
        proof_data: quest.proof_type === 'TEXT_REPORT' ? { text: report } : {},
      }),
    onSuccess: (data) => {
      const totalXp    = data.earned_xp
      const totalCoins = data.earned_coins
      setReward({ xp: totalXp, coins: totalCoins })
      setTimeout(() => {
        setReward(null)
        setShowProof(false)
        queryClient.invalidateQueries({ queryKey: ['quests'] })
        queryClient.invalidateQueries({ queryKey: ['character'] })
        queryClient.invalidateQueries({ queryKey: ['aspects'] })
      }, 2000)
    },
  })

  const totalXp    = quest.aspect_rewards.reduce((s, r) => s + r.xp, 0)
  const totalCoins = quest.aspect_rewards.reduce((s, r) => s + r.coins, 0)

  return (
    <div className="card relative overflow-hidden">
      {/* Reward overlay */}
      <AnimatePresence>
        {reward && (
          <motion.div
            initial={{ opacity: 0, scale: 0.8 }}
            animate={{ opacity: 1, scale: 1 }}
            exit={{ opacity: 0 }}
            className="absolute inset-0 bg-gray-900/95 flex flex-col items-center justify-center z-10 rounded-2xl"
          >
            <motion.div
              initial={{ y: 10 }}
              animate={{ y: -5 }}
              className="text-4xl mb-2"
            >
              ✅
            </motion.div>
            <p className="font-bold text-lg text-white">Выполнено!</p>
            <div className="flex gap-4 mt-2">
              <span className="text-brand-400 font-semibold">+{reward.xp} XP</span>
              <span className="text-gold-400 font-semibold">+{reward.coins} 💰</span>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Header */}
      <div className="flex items-start justify-between gap-2 mb-2">
        <div className="flex items-center gap-2 flex-wrap">
          <span className={clsx('text-xs px-2 py-0.5 rounded-full font-medium', DIFFICULTY_STYLES[quest.difficulty])}>
            {quest.difficulty}
          </span>
          {quest.direction && (
            <span className="text-xs text-gray-500">
              {quest.direction.icon} {quest.direction.name}
            </span>
          )}
        </div>
        <span className="text-xs text-gray-600 shrink-0">
          {quest.type === 'DAILY' ? 'Дн' : quest.type === 'WEEKLY' ? 'Нед' : '★'}
        </span>
      </div>

      {/* Title & description */}
      <h3 className="font-semibold text-white mb-1">{quest.title}</h3>
      <p className="text-sm text-gray-400 mb-3">{quest.description}</p>

      {/* Aspect rewards */}
      <div className="flex gap-2 mb-3 flex-wrap">
        {quest.aspect_rewards.map((r) => (
          <span key={r.aspect} className="text-xs bg-gray-800 px-2 py-0.5 rounded-lg text-gray-300">
            {r.aspect} +{r.xp}xp
          </span>
        ))}
      </div>

      {/* Rewards & action */}
      <div className="flex items-center justify-between">
        <div className="flex gap-3 text-sm">
          <span className="text-brand-400 font-medium">+{totalXp} XP</span>
          <span className="text-gold-400 font-medium">+{totalCoins} 💰</span>
        </div>

        {!showProof ? (
          <button
            onClick={() => quest.proof_type === 'CHECKBOX' ? completeMutation.mutate() : setShowProof(true)}
            disabled={completeMutation.isPending}
            className="btn-primary py-2 px-4 text-sm"
          >
            {PROOF_LABELS[quest.proof_type]}
          </button>
        ) : null}
      </div>

      {/* Proof form */}
      <AnimatePresence>
        {showProof && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: 'auto', opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            className="overflow-hidden"
          >
            <div className="mt-3 pt-3 border-t border-gray-800">
              {quest.proof_type === 'TEXT_REPORT' && (
                <textarea
                  placeholder="Напиши 2-3 предложения о выполнении..."
                  value={report}
                  onChange={(e) => setReport(e.target.value)}
                  rows={3}
                  className="w-full bg-gray-800 rounded-xl px-3 py-2 text-sm text-white placeholder-gray-500 resize-none focus:outline-none focus:ring-1 focus:ring-brand-500 mb-3"
                />
              )}
              {quest.proof_type === 'PHOTO' && (
                <p className="text-sm text-gray-400 mb-3">📷 Загрузка фото (скоро)</p>
              )}
              {quest.tip && (
                <p className="text-xs text-gray-500 italic mb-3">💡 {quest.tip}</p>
              )}
              <div className="flex gap-2">
                <button onClick={() => setShowProof(false)} className="btn-secondary flex-1 py-2 text-sm">
                  Отмена
                </button>
                <button
                  onClick={() => completeMutation.mutate()}
                  disabled={completeMutation.isPending || (quest.proof_type === 'TEXT_REPORT' && report.length < 10)}
                  className="btn-primary flex-1 py-2 text-sm"
                >
                  Подтвердить ✓
                </button>
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}
