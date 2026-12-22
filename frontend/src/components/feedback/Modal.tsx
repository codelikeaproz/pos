import { ReactNode, RefObject, useEffect, useId, useRef } from 'react'
import { AppIcons, iconSize, iconStroke } from '../../lib/uiIcons'
import { Button } from '../ui/Button'
import './modal.css'

const focusable = 'button, input:not([type="hidden"]), select, textarea, a[href], [tabindex], [contenteditable="true"]'

function activeDialog(): HTMLElement | undefined {
  return Array.from(document.querySelectorAll<HTMLElement>('.ui-modal__dialog')).at(-1)
}

function isAvailable(element: HTMLElement): boolean {
  return !element.matches(':disabled') && !element.closest('[inert]') && element.getClientRects().length > 0 && getComputedStyle(element).visibility === 'visible'
}

export type ModalProps = {
  open: boolean
  title: string
  children: ReactNode
  onClose: () => void
  onEscape?: () => void
  actions?: ReactNode
  size?: 'default' | 'large' | 'wide'
  initialFocusRef?: RefObject<HTMLElement | null>
}

export function Modal({ open, title, children, onClose, onEscape = onClose, actions, size = 'default', initialFocusRef }: ModalProps) {
  const titleId = useId()
  const dialogRef = useRef<HTMLDivElement>(null)
  const onEscapeRef = useRef(onEscape)

  useEffect(() => {
    onEscapeRef.current = onEscape
  }, [onEscape])

  useEffect(() => {
    if (!open) {
      return
    }

    const dialog = dialogRef.current
    if (!dialog) return
    const previous = document.activeElement instanceof HTMLElement ? document.activeElement : null
    const tabbable = () => Array.from(dialog.querySelectorAll<HTMLElement>(focusable))
      .filter((element) => element.tabIndex >= 0 && isAvailable(element))
    const frame = window.requestAnimationFrame(() => {
      if (activeDialog() !== dialog) return
      const firstField = tabbable().find((element) => element.closest('.ui-modal__body'))
      const initial = initialFocusRef?.current
      const target = initial && dialog.contains(initial) && isAvailable(initial) ? initial : firstField ?? dialog
      target.focus({ preventScroll: true })
    })

    const onKeyDown = (event: KeyboardEvent): void => {
      if (activeDialog() !== dialog || event.isComposing) return
      if (event.key === 'Escape') {
        event.preventDefault()
        event.stopImmediatePropagation()
        if (!event.repeat) onEscapeRef.current()
        return
      }
      const active = document.activeElement
      if (event.key === 'Tab') {
        const targets = tabbable()
        const first = targets[0]
        const last = targets.at(-1)
        if (active instanceof HTMLElement && active !== dialog && dialog.contains(active) && !targets.includes(active)) {
          const ordered = event.shiftKey ? targets.reverse() : targets
          const direction = event.shiftKey ? Node.DOCUMENT_POSITION_PRECEDING : Node.DOCUMENT_POSITION_FOLLOWING
          const target = ordered.find((element) => active.compareDocumentPosition(element) & direction) ?? ordered[0] ?? dialog
          event.preventDefault()
          target.focus()
        } else if (!first || !dialog.contains(active) || active === dialog || (event.shiftKey ? active === first : active === last)) {
          event.preventDefault()
          const target = (event.shiftKey ? last : first) ?? dialog
          target.focus()
        }
      } else if ((event.key === 'Enter' || event.key === ' ') && !dialog.contains(active)) {
        event.preventDefault()
        event.stopImmediatePropagation()
      }
    }

    document.addEventListener('keydown', onKeyDown, true)
    return () => {
      document.removeEventListener('keydown', onKeyDown, true)
      window.cancelAnimationFrame(frame)
      window.requestAnimationFrame(() => {
        const next = activeDialog()
        if (previous?.isConnected && isAvailable(previous) && (!next || next.contains(previous)) && document.activeElement === document.body) {
          previous.focus({ preventScroll: true })
        }
      })
    }
  }, [open, initialFocusRef])

  if (!open) {
    return null
  }

  return (
    <div className="ui-modal" role="presentation">
      <button
        type="button"
        className="ui-modal__backdrop"
        aria-label="Close dialog"
        tabIndex={-1}
        onClick={onClose}
      />
      <div
        ref={dialogRef}
        className={`ui-modal__dialog${size === 'large' ? ' ui-modal__dialog--large' : size === 'wide' ? ' ui-modal__dialog--wide' : ''}`}
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        tabIndex={-1}
      >
        <header className="ui-modal__header">
          <h2 id={titleId} className="ui-modal__title">
            {title}
          </h2>
          <Button
            variant="ghost"
            aria-label="Close"
            onClick={onClose}
            icon={<AppIcons.close size={iconSize} strokeWidth={iconStroke} />}
          />
        </header>
        <div className="ui-modal__body">{children}</div>
        {actions ? <footer className="ui-modal__actions">{actions}</footer> : null}
      </div>
    </div>
  )
}
