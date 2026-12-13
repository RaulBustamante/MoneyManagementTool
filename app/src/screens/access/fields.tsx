import { useId, type ReactNode } from 'react'

/** Labeled input of the access screens: here the label goes on top, there is room for it. */
export function AccessField({ label, hint, type = 'text', value, onChange, autoComplete, inputMode, autoFocus = false }: {
  label: string
  hint?: ReactNode
  type?: 'text' | 'email' | 'password'
  value: string
  onChange: (value: string) => void
  autoComplete: string
  inputMode?: 'numeric' | 'email'
  autoFocus?: boolean
}) {
  const id = useId()
  return (
    <div className="access-field">
      <label htmlFor={id}>{label}</label>
      <input
        id={id} className="text-input" type={type} value={value} autoComplete={autoComplete} inputMode={inputMode} autoFocus={autoFocus}
        autoCapitalize={type === 'text' && autoComplete === 'name' ? 'words' : 'none'} autoCorrect="off" spellCheck={false}
        aria-describedby={hint === undefined ? undefined : `${id}-hint`} onChange={(event) => onChange(event.target.value)}
      />
      {hint !== undefined && <p className="field-note" id={`${id}-hint`}>{hint}</p>}
    </div>
  )
}
