import { useQuery } from '@tanstack/react-query'
import api from '../api/client'

interface ActivityItem {
  user_name: string
  avatar: string
  description: string
  coins: number
  time: string
}

export default function CircleActivityWidget() {
  const { data } = useQuery({
    queryKey: ['circle', 'activity'],
    queryFn: () => api.get<{ activity: ActivityItem[] }>('/circle/activity').then((r) => r.data),
    refetchInterval: 15_000,
  })

  const { data: circleData } = useQuery({
    queryKey: ['circle'],
    queryFn: () => api.get('/circle').then((r) => r.data),
  })

  if (!circleData?.circle) return null

  const activity = data?.activity ?? []

  return (
    <div className="card">
      <div className="flex items-center justify-between mb-3">
        <p className="text-xs text-gray-500 font-medium">👥 {circleData.circle.name}</p>
        {circleData.weekly_goal && (
          <p className="text-xs text-gray-500">
            {circleData.weekly_goal.completed_count}/{circleData.weekly_goal.target_count} квестов
          </p>
        )}
      </div>

      {/* Members row */}
      <div className="flex gap-2 mb-3 overflow-x-auto pb-1">
        {circleData.members?.map((m: any) => (
          <div key={m.user_id} className="flex flex-col items-center shrink-0">
            <div className={`relative w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center text-sm ${m.is_online ? 'ring-2 ring-green-500' : ''}`}>
              {m.avatar === 'default' ? '👤' : m.avatar}
              {m.is_online && (
                <span className="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-green-500 rounded-full border border-gray-900" />
              )}
            </div>
            <p className="text-xs text-gray-500 mt-1 max-w-[40px] truncate">{m.name.split(' ')[0]}</p>
          </div>
        ))}
      </div>

      {/* Weekly goal progress */}
      {circleData.weekly_goal && (
        <div className="mb-3">
          <div className="h-1 bg-gray-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-brand-500 rounded-full transition-all"
              style={{ width: `${Math.min(100, (circleData.weekly_goal.completed_count / circleData.weekly_goal.target_count) * 100)}%` }}
            />
          </div>
        </div>
      )}

      {/* Activity feed */}
      {activity.length > 0 && (
        <div className="space-y-2 max-h-28 overflow-y-auto">
          {activity.slice(0, 5).map((item, i) => (
            <div key={i} className="flex items-start gap-2 text-xs">
              <span className="text-base leading-none">{item.avatar === 'default' ? '👤' : item.avatar}</span>
              <div className="flex-1 min-w-0">
                <span className="font-medium text-gray-300">{item.user_name.split(' ')[0]} </span>
                <span className="text-gray-500">{item.description}</span>
              </div>
              <span className="text-gray-600 shrink-0">{item.time}</span>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
