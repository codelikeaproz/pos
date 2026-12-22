import { NavLink } from 'react-router-dom'
import { useAuth } from '../../features/auth/AuthContext'
import { iconSizeNav, iconStroke } from '../../lib/icons'
import { getSidebarNavigation } from '../../lib/navigation'
import { SidebarGroup } from './SidebarGroup'
import './app-sidebar.css'

export function AppSidebar({ hidden = false }: { hidden?: boolean }) {
  const { currentUser } = useAuth()
  if (!currentUser) return null
  const { standalone, groups } = getSidebarNavigation(currentUser.role)

  return <aside hidden={hidden} className="app-sidebar" aria-label="Main navigation">
    <nav className="app-sidebar__nav" aria-label="Modules">
      {standalone.map(({ path, label, icon: Icon }) => (
        <NavLink key={path} to={path} className={({ isActive }) => `app-sidebar__link${isActive ? ' is-active' : ''}`}>
          <Icon size={iconSizeNav} strokeWidth={iconStroke} aria-hidden="true" />
          <span className="app-sidebar__label">{label}</span>
        </NavLink>
      ))}
      {groups.map((group) => <SidebarGroup key={group.key} group={group} />)}
    </nav>
  </aside>
}
