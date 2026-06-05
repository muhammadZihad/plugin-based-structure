import type { SlotContribution, SlotName } from './types';

const REGISTRY: Map<SlotName, SlotContribution[]> = new Map();

export function register(c: SlotContribution): void {
  const list = REGISTRY.get(c.slot) ?? [];
  if (list.some((x) => x.id === c.id)) return; // idempotent
  list.push(c);
  list.sort((a, b) => (a.priority ?? 10) - (b.priority ?? 10));
  REGISTRY.set(c.slot, list);
}

export function getRegistry(slot: SlotName): SlotContribution[] {
  return REGISTRY.get(slot) ?? [];
}
