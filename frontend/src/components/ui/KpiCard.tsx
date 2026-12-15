import './kpi-card.css'

export type Kpi = { label: string; value: string | number; context?: string; tone?: 'warning' }

export function KpiCard({ kpi }: { kpi: Kpi }) {
  return <article className={kpi.tone ? 'kpi-card kpi-card--warning' : 'kpi-card'}>
    <span className="kpi-card__label">{kpi.label}</span>
    <strong>{kpi.value}</strong>
    {kpi.context ? <small>{kpi.context}</small> : null}
  </article>
}
