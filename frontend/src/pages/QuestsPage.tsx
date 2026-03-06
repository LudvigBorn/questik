import { useQuery } from '@tanstack/react-query'
import { questsApi } from '../api/quests'
import QuestCard from '../components/QuestCard'

export default function QuestsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['quests', 'active'],
    queryFn: questsApi.active,
    refetchOnWindowFocus: true,
  })

  return (
    <div className="px-4 py-5">
      <h1 className="text-xl font-bold mb-5">Квесты</h1>

      {isLoading && (
        <div className="space-y-3">
          {[1, 2, 3].map((i) => (
            <div key={i} className="card animate-pulse h-36 bg-gray-900/50" />
          ))}
        </div>
      )}

      {!isLoading && !data?.quests.length && (
        <div className="card text-center py-10">
          <p className="text-3xl mb-3">🎉</p>
          <p className="font-semibold text-gray-300">Все квесты выполнены!</p>
          <p className="text-sm text-gray-500 mt-1">Новые откроются завтра в 07:00</p>
        </div>
      )}

      <div className="space-y-3">
        {data?.quests.map((quest) => (
          <QuestCard key={quest.id} quest={quest} />
        ))}
      </div>
    </div>
  )
}
