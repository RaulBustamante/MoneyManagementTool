import { useSession } from '../state/session'
import { useUi } from '../state/ui'

/** While the account shows made-up weeks, it says so on every screen, with the way out at hand. */
export function ExampleNote() {
  const { session } = useSession()
  const { open } = useUi()
  if (session.status !== 'ready' || !session.me.example_data) return null

  return (
    <div className="example-note" role="note">
      <p>Estás viendo datos de ejemplo. Cuando quieras, bórralos y empieza con tus números.</p>
      <button className="link" type="button" onClick={() => open({ kind: 'eraseExamples' })}>Borrarlos</button>
    </div>
  )
}
