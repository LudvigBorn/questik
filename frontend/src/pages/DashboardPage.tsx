import { useQuery } from '@tanstack/react-query'
import api from '../api/client'
import { questsApi } from '../api/quests'
import { vowsApi } from '../api/vows'
import QuestCard from '../components/QuestCard'
import VowCard from '../components/VowCard'
import RadarChart from '../components/RadarChart'
import CircleActivityWidget from '../components/CircleActivityWidget'

export default function DashboardPage() {
  const { data: quests } = useQuery({
    queryKey: ['quests', 'active'],
    queryFn: questsApi.active,
    refetchInterval: 30_000,
  })

  const { data: vows } = useQuery({
    queryKey: ['vows'],
    queryFn: vowsApi.list,
    refetchInterval: 30_000,
  })

  const { data: aspects } = useQuery({
    queryKey: ['aspects'],
    queryFn: () => api.get('/character/aspects').then((r) => r.data.aspects),
  })

  const activeVows = vows?.vows.filter((v) =>
    ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING'].includes(v.status)
  ) ?? []

  const todayVows = activeVows.filter((v) => v.can_checkin)

  return (
    <div className="px-4 py-5 space-y-6">
      {/* Radar chart */}
      {aspects && aspects.length > 0 && (
        <div className="card">
          <p className="text-xs text-gray-500 font-medium mb-3">Аспекты персонажа</p>
          <RadarChart aspects={aspects} />
        </div>
      )}

      {/* Circle activity */}
      <CircleActivityWidget />

      {/* Vows that need checkin today */}
      {todayVows.length > 0 && (
        <section>
          <h2 className="text-sm font-semibold text-gray-400 mb-3 flex items-center gap-2">
            🔥 Обеты — сегодня
            <span className="bg-brand-600 text-white text-xs px-2 py-0.5 rounded-full">
              {todayVows.length}
            </span>
          </h2>
          <div className="space-y-3">
            {todayVows.map((vow) => (
              <VowCard key={vow.id} vow={vow} compact />
            ))}
          </div>
        </section>
      )}

      {/* Active quests */}
      <section>
        <h2 className="text-sm font-semibold text-gray-400 mb-3 flex items-center gap-2">
          ⚔️ Активные квесты
          {quests && (
            <span className="bg-gray-800 text-gray-300 text-xs px-2 py-0.5 rounded-full">
              {quests.quests.length}
            </span>
          )}
        </h2>
        {!quests?.quests.length ? (
          <div className="card text-center py-8 text-gray-500">
            <p className="text-2xl mb-2">🎉</p>
            <p className="text-sm">Все квесты выполнены!</p>
            <p className="text-xs mt-1">Новые откроются утром</p>
          </div>
        ) : (
          <div className="space-y-3">
            {quests.quests.map((quest) => (
              <QuestCard key={quest.id} quest={quest} />
            ))}
          </div>
        )}
      </section>
    </div>
  )
}
