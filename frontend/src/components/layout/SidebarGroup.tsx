import { useEffect, useId, useState } from 'react'
import { matchPath, NavLink, useLocation } from 'react-router-dom'
import { iconSizeNav } from '../../lib/uiIcons'
import type { SidebarGroupConfig } from '../../lib/navigation'

export function SidebarGroup({ group }: { group: SidebarGroupConfig }) {
  const { pathname } = useLocation()
  const panelId = useId()
  const activePath = group.items.find(({ path }) => matchPath({ path, end: false }, pathname))?.path
  const [expanded, setExpanded] = useState(Boolean(activePath))
  const Icon = group.icon

  useEffect(() => {
    if (activePath) setExpanded(true)
  }, [activePath, pathname])

  return <div className="app-sidebar__group">
    <button
      type="button"
      className={`app-sidebar__link app-sidebar__group-toggle${activePath ? ' has-active-child' : ''}`}
      aria-expanded={expanded}
      aria-controls={panelId}
      onClick={() => setExpanded((open) => !open)}
    >
      <Icon size={iconSizeNav} aria-hidden="true" />
      <span className="app-sidebar__label">{group.label}</span>
      <span className="app-sidebar__chevron" aria-hidden="true" />
    </button>
    <div id={panelId} className="app-sidebar__group-panel" data-expanded={expanded} inert={!expanded}>
      <div className="app-sidebar__group-clip">
        <ul className="app-sidebar__children">
          {group.items.map(({ path, label, icon: ChildIcon }) => (
            <li key={path}>
              <NavLink to={path} className={({ isActive }) => `app-sidebar__link app-sidebar__child${isActive ? ' is-active' : ''}`}>
                <ChildIcon size={16} aria-hidden="true" />
                <span>{label}</span>
              </NavLink>
            </li>
          ))}
        </ul>
      </div>
    </div>
  </div>
}
