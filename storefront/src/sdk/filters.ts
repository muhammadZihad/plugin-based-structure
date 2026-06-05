/**
 * Frontend filter bus — mirrors backend Acme\Engine\Support\Hook::filter.
 *
 * Modules subscribe to a named filter; callers `await filter(name, value, ctx)`
 * and each subscriber may return a (possibly new) value. Subscribers are
 * called in priority order. Returning the value unchanged is a no-op.
 *
 * Filters are ASYNC so subscribers can prompt the user (modal, confirm dialog)
 * before resolving — this is what makes the confirmation-modal module possible
 * without the engine knowing the module exists.
 */
export type FilterName = 'checkout.confirm_place_order' | 'cart.checkout_href';
export type FilterContext = Record<string, unknown>;

type Subscriber<T> = {
  id: string;
  priority: number;
  fn: (value: T, ctx: FilterContext) => T | Promise<T>;
};

const SUBSCRIBERS: Map<FilterName, Subscriber<unknown>[]> = new Map();

export function onFilter<T>(
  name: FilterName,
  fn: (value: T, ctx: FilterContext) => T | Promise<T>,
  opts: { id: string; priority?: number },
): void {
  const list = (SUBSCRIBERS.get(name) ?? []) as Subscriber<unknown>[];
  if (list.some((s) => s.id === opts.id)) return;
  list.push({ id: opts.id, priority: opts.priority ?? 10, fn: fn as Subscriber<unknown>['fn'] });
  list.sort((a, b) => a.priority - b.priority);
  SUBSCRIBERS.set(name, list);
}

export async function filter<T>(name: FilterName, value: T, ctx: FilterContext = {}): Promise<T> {
  const list = (SUBSCRIBERS.get(name) ?? []) as Subscriber<unknown>[];
  let v: unknown = value;
  for (const s of list) {
    v = await s.fn(v, ctx);
  }
  return v as T;
}
