/** Same shape as the sentence with the figure, so nothing jumps when it arrives. */
export function Loading() {
  return (
    <div aria-busy="true" aria-label="Cargando">
      <div className="hero">
        <div className="skeleton" style={{ width: 110, height: 22 }} />
        <div className="skeleton" style={{ width: 220, height: 56, margin: '10px 0' }} />
        <div className="skeleton" style={{ width: 200, height: 22 }} />
      </div>
      <div className="actions">
        <div className="skeleton" style={{ flex: 1, height: 50, borderRadius: 999 }} />
        <div className="skeleton" style={{ flex: 1, height: 50, borderRadius: 999 }} />
      </div>
      <RowsLoading />
    </div>
  )
}

export function RowsLoading({ rows = 3 }: { rows?: number }) {
  return (
    <div className="section" aria-hidden="true">
      {Array.from({ length: rows }, (_, index) => (
        <div className="row" key={index}>
          <div className="skeleton" style={{ width: 44, height: 36 }} />
          <div className="skeleton" style={{ flex: 1, height: 20 }} />
          <div className="skeleton" style={{ width: 70, height: 20 }} />
        </div>
      ))}
    </div>
  )
}

export function Failure({ message, onRetry }: { message: string; onRetry: () => void }) {
  return (
    <section className="hero">
      <h1 className="screen-title">No pude traer tus datos</h1>
      <p className="screen-lead">{message}</p>
      <button className="btn btn-primary" type="button" onClick={onRetry} style={{ marginTop: 20 }}>Intentar otra vez</button>
    </section>
  )
}
