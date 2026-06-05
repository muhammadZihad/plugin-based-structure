import type { ComponentType } from 'react';

export type SlotName =
  | 'checkout.payment_methods'
  | 'auth.login_providers'
  | 'product.tabs'
  | 'app.root'
  | 'checkout.sections';

export type SlotContext = Record<string, unknown>;

export type SlotContribution = {
  slot: SlotName;
  id: string;
  component: ComponentType<{ context: SlotContext }>;
  priority?: number;
  /** For payment methods, the gateway key on the backend. */
  matches?: (ctx: SlotContext) => boolean;
};
