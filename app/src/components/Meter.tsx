export function Meter({ value, total, label, over = false }: { value: number; total: number; label: string; over?: boolean }) {
  const percent = total <= 0 ? 0 : Math.max(0, Math.min(100, Math.round((value / total) * 100)))
  return (
    <div className={over ? 'meter is-faltante' : 'meter'} role="progressbar" aria-valuemin={0} aria-valuemax={100} aria-valuenow={percent} aria-label={label}>
      <span style={{ width: `${percent}%` }} />
    </div>
  )
}
