import type { DesktopMenu } from '../../types/electron-api'

const menus: DesktopMenu[] = ['File', 'Edit', 'View', 'Window']

export function DesktopTitleBar() {
  const openMenu = window.electronAPI?.openDesktopMenu
  if (!openMenu) return null

  return <div className="desktop-title-bar">
    <div className="desktop-title-bar__content">
      <img className="desktop-title-bar__icon" src="/mascot-logo.ico" alt="POS System" title="POS System" draggable={false} />
      <nav aria-label="Application menu">
        {menus.map((menu) => <button
          key={menu}
          type="button"
          aria-haspopup="menu"
          onMouseDown={(event) => { if (event.button === 0) event.preventDefault() }}
          onClick={(event) => {
            const { left, bottom } = event.currentTarget.getBoundingClientRect()
            void openMenu(menu, Math.round(left), Math.round(bottom))
          }}
        >{menu}</button>)}
      </nav>
    </div>
  </div>
}
