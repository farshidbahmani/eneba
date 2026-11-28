export function isPointerDownOutside(root: HTMLElement | null, target: EventTarget | null): boolean {
  if (!root || target == null) {
    return true;
  }
  if (target instanceof Node) {
    return !root.contains(target);
  }
  return true;
}

export function shouldCloseOnEscapeKey(key: string): boolean {
  return key === 'Escape';
}