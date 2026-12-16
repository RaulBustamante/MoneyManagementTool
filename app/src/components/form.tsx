import { useId, useLayoutEffect, useRef, useState, type FormEvent, type ReactNode } from 'react'
import { formatMoney, parseMoney } from '../lib/money'

/** Form pieces of the sheets: one look, native controls, labels always tied to their input. */

export function Form({ onSubmit, children }: { onSubmit: () => void; children: ReactNode }) {
  return (
    <form
      className="stack"
      noValidate
      onSubmit={(event: FormEvent) => {
        event.preventDefault()
        onSubmit()
      }}
    >
      {children}
    </form>
  )
}

/** The amount that matters in the sheet, typed big. */
export function AmountField({ value, onChange, label = 'Monto en pesos', currency = 'MXN', autoFocus = true }: {
  value: string
  onChange: (value: string) => void
  label?: string
  currency?: string
  autoFocus?: boolean
}) {
  const id = useId()
  return (
    <div className="amount-field">
      <span className="currency" aria-hidden="true">$</span>
      <label className="visually-hidden" htmlFor={id}>{label}</label>
      <input
        id={id} inputMode="decimal" autoComplete="off" placeholder="0" data-autofocus={autoFocus || undefined} enterKeyHint="done"
        value={value} onChange={(event) => onChange(event.target.value)}
      />
      {currency !== 'MXN' && <span className="currency" aria-hidden="true">{currency}</span>}
    </div>
  )
}

interface RowProps {
  label: string
  hint?: string
}

function Row({ label, hint, id, children }: RowProps & { id: string; children: ReactNode }) {
  return (
    <div className="field">
      <label htmlFor={id}>{label}{hint !== undefined && <span className="field-hint">{hint}</span>}</label>
      {children}
    </div>
  )
}

export function TextRow({ label, hint, value, onChange, placeholder, maxLength = 60, autoFocus = false }: RowProps & {
  value: string
  onChange: (value: string) => void
  placeholder?: string
  maxLength?: number
  autoFocus?: boolean
}) {
  const id = useId()
  return (
    <Row label={label} hint={hint} id={id}>
      <input id={id} type="text" autoComplete="off" value={value} placeholder={placeholder} maxLength={maxLength} data-autofocus={autoFocus || undefined} onChange={(event) => onChange(event.target.value)} />
    </Row>
  )
}

export function MoneyRow({ label, hint, value, onChange, placeholder = '$0' }: RowProps & {
  value: string
  onChange: (value: string) => void
  placeholder?: string
}) {
  const id = useId()
  const field = useRef<HTMLInputElement>(null)
  const isFresh = useRef(false)
  const hasTyped = useRef(false)
  const [isEditing, setEditing] = useState(false)
  const cents = parseMoney(value)

  // On the way in "$1,600" becomes "1600" and the caret would stay beside it: what is typed replaces it.
  useLayoutEffect(() => {
    if (isEditing) field.current?.select()
  }, [isEditing])

  return (
    <Row label={label} hint={hint} id={id}>
      <input
        ref={field} id={id} className="num" inputMode="decimal" autoComplete="off" placeholder={placeholder}
        value={isEditing || cents === null ? value : formatMoney(cents)}
        onFocus={() => {
          isFresh.current = true
          hasTyped.current = false
          setEditing(true)
        }}
        onClick={() => {
          // The click that gives the focus also moves the caret, and Safari moves it again after this event.
          // The next clicks are to correct a digit, and a digit typed in between is never selected away.
          if (isFresh.current) window.setTimeout(() => hasTyped.current || field.current?.select(), 0)
          isFresh.current = false
        }}
        onBlur={() => setEditing(false)}
        onChange={(event) => {
          isFresh.current = false
          hasTyped.current = true
          onChange(event.target.value)
        }}
      />
    </Row>
  )
}

export function NumberRow({ label, hint, value, onChange, placeholder, decimal = false }: RowProps & {
  value: string
  onChange: (value: string) => void
  placeholder?: string
  decimal?: boolean
}) {
  const id = useId()
  return (
    <Row label={label} hint={hint} id={id}>
      <input id={id} className="num" inputMode={decimal ? 'decimal' : 'numeric'} autoComplete="off" value={value} placeholder={placeholder} onChange={(event) => onChange(event.target.value)} />
    </Row>
  )
}

export function DateRow({ label, hint, value, onChange, min, max }: RowProps & {
  value: string
  onChange: (value: string) => void
  min?: string
  max?: string
}) {
  const id = useId()
  return (
    <Row label={label} hint={hint} id={id}>
      <input id={id} type="date" value={value} min={min} max={max} onChange={(event) => onChange(event.target.value)} />
    </Row>
  )
}

export function SelectRow<T extends string | number>({ label, hint, value, options, onChange, placeholder }: RowProps & {
  value: T | null
  options: { value: T; label: string }[]
  onChange: (value: T) => void
  placeholder?: string
}) {
  const id = useId()
  return (
    <Row label={label} hint={hint} id={id}>
      <select
        id={id}
        value={value ?? ''}
        onChange={(event) => {
          const chosen = options.find((option) => String(option.value) === event.target.value)
          if (chosen !== undefined) onChange(chosen.value)
        }}
      >
        {(value === null || placeholder !== undefined) && <option value="" disabled>{placeholder ?? 'Elige'}</option>}
        {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
      </select>
    </Row>
  )
}

export function ToggleRow({ label, hint, checked, onChange }: RowProps & { checked: boolean; onChange: (checked: boolean) => void }) {
  const id = useId()
  return (
    <Row label={label} hint={hint} id={id}>
      <input id={id} className="switch" type="checkbox" role="switch" checked={checked} onChange={(event) => onChange(event.target.checked)} />
    </Row>
  )
}

export function Segmented<T extends string>({ label, value, options, onChange }: {
  label: string
  value: T
  options: { value: T; label: ReactNode }[]
  onChange: (value: T) => void
}) {
  return (
    <div className="segmented" role="group" aria-label={label}>
      {options.map((option) => (
        <button key={option.value} type="button" aria-pressed={option.value === value} onClick={() => onChange(option.value)}>{option.label}</button>
      ))}
    </div>
  )
}

export function Chips<T extends string | number>({ label, value, options, onChange }: {
  label: string
  value: T | null
  options: { value: T; label: string }[]
  onChange: (value: T) => void
}) {
  return (
    <div className="chips" role="group" aria-label={label}>
      {options.map((option) => (
        <button key={option.value} className="chip" type="button" aria-pressed={option.value === value} onClick={() => onChange(option.value)}>{option.label}</button>
      ))}
    </div>
  )
}

/** Optional details that most people skip. */
export function More({ summary, open = false, children }: { summary: string; open?: boolean; children: ReactNode }) {
  return (
    <details className="more" open={open}>
      <summary>{summary}</summary>
      <div>{children}</div>
    </details>
  )
}

export function Submit({ children, busy, busyText = 'Guardando…', disabled = false, error }: { children: ReactNode; busy: boolean; busyText?: string; disabled?: boolean; error: string | null }) {
  return (
    <div className="submit">
      {error !== null && <p className="form-error" role="alert">{error}</p>}
      <button className="btn btn-primary btn-block" type="submit" disabled={disabled || busy} aria-busy={busy}>{busy ? busyText : children}</button>
    </div>
  )
}
