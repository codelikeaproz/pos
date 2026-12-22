export const posShortcutMaxLength = 32
export const posShortcutPattern = '[1-9][0-9]*(?:\\.(?:0|[1-9][0-9]*))*'

const shortcutCommand = new RegExp(`^(${posShortcutPattern})(?:\\*(\\d{1,9}(?:\\.\\d{1,2})?))?$`)

export function parsePosShortcutCommand(value: string) {
  if (!/^\d[\d.]*(?:\*[\d.]*)?$/.test(value)) return null
  const match = shortcutCommand.exec(value)
  if (!match || match[1].length > posShortcutMaxLength) return { valid: false } as const
  return { valid: true, code: match[1], quantity: match[2] ?? '1' } as const
}
