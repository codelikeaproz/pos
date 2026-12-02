import { useAuth } from '../features/auth/AuthContext'
import { roleLabel } from '../types/auth'

export function RoleHomePage() {
  const { currentUser } = useAuth()

  return <section className="page">
    <header className="page__header">
      <div>
        <h1 className="page__title">{currentUser ? roleLabel(currentUser.role) : 'Workspace'}</h1>
        <p className="page__description">Station: {currentUser?.station?.name ?? 'Not assigned'}</p>
      </div>
    </header>
    <p>This role is ready for its next operational phase.</p>
  </section>
}
