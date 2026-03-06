import {
  RadarChart as RechartsRadar,
  PolarGrid,
  PolarAngleAxis,
  Radar,
  ResponsiveContainer,
} from 'recharts'

interface Aspect {
  aspect: string
  label: string
  level: number
  xp: number
}

interface Props {
  aspects: Aspect[]
}

export default function RadarChart({ aspects }: Props) {
  const data = aspects.map((a) => ({
    subject: a.label,
    value: a.level,
    fullMark: 20,
  }))

  return (
    <ResponsiveContainer width="100%" height={200}>
      <RechartsRadar data={data} margin={{ top: 5, right: 20, bottom: 5, left: 20 }}>
        <PolarGrid stroke="#374151" />
        <PolarAngleAxis dataKey="subject" tick={{ fill: '#9ca3af', fontSize: 11 }} />
        <Radar
          dataKey="value"
          stroke="#c026d3"
          fill="#c026d3"
          fillOpacity={0.25}
          strokeWidth={2}
        />
      </RechartsRadar>
    </ResponsiveContainer>
  )
}
