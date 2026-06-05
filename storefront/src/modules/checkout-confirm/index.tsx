'use client';
import React, { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { onFilter } from '@acme/sdk';
import { Button, money } from '@acme/ui';

type PendingRequest = {
  ctx: {
    gateway?: string;
    total_cents?: number;
    currency?: string;
    items?: { name: string; quantity: number; line_total_cents: number }[];
  };
  resolve: (proceed: boolean) => void;
};

let setPendingFn: ((p: PendingRequest | null) => void) | null = null;

function ConfirmModalHost(_: { context?: unknown }) {
  const [pending, setPending] = useState<PendingRequest | null>(null);
  const [mounted, setMounted] = useState(false);

  useEffect(() => {
    setMounted(true);
    setPendingFn = setPending;
    return () => {
      setPendingFn = null;
    };
  }, []);

  if (!mounted || !pending) return null;

  const total = pending.ctx.total_cents ?? 0;
  const currency = pending.ctx.currency ?? 'USD';
  const items = pending.ctx.items ?? [];
  const gateway = pending.ctx.gateway ?? 'unknown';

  function close(proceed: boolean) {
    pending!.resolve(proceed);
    setPending(null);
  }

  return createPortal(
    <div
      role="dialog"
      aria-modal="true"
      onClick={() => close(false)}
      style={{
        position: 'fixed',
        inset: 0,
        background: 'rgba(15,15,15,0.55)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        zIndex: 1000,
      }}
    >
      <div
        onClick={(e) => e.stopPropagation()}
        style={{
          background: '#fff',
          borderRadius: 12,
          padding: '1.5rem',
          width: 'min(420px, 92vw)',
          boxShadow: '0 24px 80px rgba(0,0,0,0.28)',
        }}
      >
        <div style={{ fontWeight: 700, fontSize: 18, marginBottom: 8 }}>Confirm your order</div>
        <div style={{ color: '#555', fontSize: 14, marginBottom: 16 }}>
          You're about to place this order. Continue?
        </div>
        <div style={{ borderTop: '1px solid #eee', paddingTop: 12 }}>
          {items.map((i, idx) => (
            <div key={idx} style={{ display: 'flex', justifyContent: 'space-between', padding: '3px 0', fontSize: 14 }}>
              <span>{i.quantity} × {i.name}</span>
              <span>{money(i.line_total_cents, currency)}</span>
            </div>
          ))}
          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              padding: '8px 0 0',
              borderTop: '1px solid #eee',
              marginTop: 8,
              fontWeight: 700,
            }}
          >
            <span>Total</span>
            <span>{money(total, currency)}</span>
          </div>
          <div style={{ color: '#666', fontSize: 12, marginTop: 8 }}>
            Payment via <strong>{gateway}</strong>
          </div>
        </div>
        <div style={{ display: 'flex', gap: 8, marginTop: 20, justifyContent: 'flex-end' }}>
          <Button variant="ghost" onClick={() => close(false)}>Cancel</Button>
          <Button onClick={() => close(true)}>Yes, place order</Button>
        </div>
      </div>
    </div>,
    document.body,
  );
}

// Subscribe to the filter. When triggered, render the modal and wait for the
// user's choice; resolve the filter value with their answer.
onFilter<boolean>(
  'checkout.confirm_place_order',
  (proceed, ctx) =>
    new Promise<boolean>((resolve) => {
      // If the host hasn't mounted (e.g. SSR), just pass through unchanged.
      if (!setPendingFn) return resolve(proceed);
      setPendingFn({ ctx: ctx as PendingRequest['ctx'], resolve });
    }),
  { id: 'checkout-confirm', priority: 10 },
);

// Register the host into the global app.root slot so the layout renders it.
import { register } from '@acme/sdk';
register({
  slot: 'app.root',
  id: 'checkout-confirm-host',
  component: ConfirmModalHost,
});

export { ConfirmModalHost };
