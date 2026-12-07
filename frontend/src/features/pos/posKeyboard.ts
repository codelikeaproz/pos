export function movePosSelection<T>(items: readonly T[], current: T | undefined, direction: -1 | 1): T | undefined {
  const index = current === undefined ? -1 : items.indexOf(current)
  if (index < 0) return items[direction === 1 ? 0 : items.length - 1]
  return items[Math.max(0, Math.min(index + direction, items.length - 1))]
}

export function blocksPosActivation(event: { repeat: boolean; isComposing: boolean }): boolean {
  return event.repeat || event.isComposing
}
