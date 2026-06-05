'use client';
import React, { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { apiClient, Slot, filter } from '@acme/sdk';
import { Card, H1, H2, Stack, Button, money } from '@acme/ui';

type PaymentMethod = { key: string; label: string };
type CartItem = { id: number; name: string; quantity: number; unit_price_cents: number; line_total_cents: number };
type Cart = { token: string; items: CartItem[]; total_cents: number };

export default function CheckoutPage() {
  const router = useRouter();
  const [methods, setMethods] = useState<PaymentMethod[]>([]);
  const [selected, setSelected] = useState<string>('cod');
  const [cart, setCart] = useState<Cart | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [clientSecret, setClientSecret] = useState<string | undefined>(undefined);

  useEffect(() => {
    apiClient.get<{ methods: PaymentMethod[] }>('/api/checkout/payment-methods').then((r) => {
      setMethods(r.methods);
      if (r.methods.length > 0 && !r.methods.find((m) => m.key === selected)) {
        setSelected(r.methods[0].key);
      }
    });
    const token = localStorage.getItem('storefront.cart');
    if (token) apiClient.get<{ data: Cart }>(`/api/cart?token=${token}`).then((r) => setCart(r.data));
  }, []);

  async function placeOrder() {
    if (!cart) return;
    setError(null);

    // Extension point: any module may gate the action (e.g. a confirmation modal).
    // The engine knows nothing about who subscribes — if no module is registered,
    // `proceed` stays `true` and checkout continues unchanged.
    const proceed = await filter<boolean>('checkout.confirm_place_order', true, {
      gateway: selected,
      total_cents: cart.total_cents,
      currency: 'USD',
      items: cart.items,
    });
    if (!proceed) return;

    setBusy(true);
    try {
      const res = await apiClient.post<{ order: { id: number; status: string }; payment: { client_payload?: { client_secret?: string } } }>(
        '/api/checkout',
        { cart_token: cart.token, gateway: selected, payment: {} },
      );
      localStorage.removeItem('storefront.cart');
      if (selected === 'stripe' && res.payment.client_payload?.client_secret) {
        // Hand off to Stripe panel — keep client_secret around for confirmation.
        setClientSecret(res.payment.client_payload.client_secret);
        sessionStorage.setItem('storefront.lastOrderId', String(res.order.id));
      } else {
        router.push(`/order/${res.order.id}`);
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Checkout failed');
    } finally {
      setBusy(false);
    }
  }

  if (!cart || cart.items.length === 0) {
    return (
      <>
        <H1>Checkout</H1>
        <div>Your cart is empty.</div>
      </>
    );
  }

  return (
    <>
      <H1>Checkout</H1>
      <Stack gap={16}>
        <Slot name="checkout.sections" />
        <Card>
          <H2>Order summary</H2>
          {cart.items.map((i) => (
            <div key={i.id} style={{ display: 'flex', justifyContent: 'space-between', padding: '4px 0' }}>
              <span>{i.quantity} × {i.name}</span>
              <span>{money(i.line_total_cents)}</span>
            </div>
          ))}
          <div style={{ display: 'flex', justifyContent: 'space-between', borderTop: '1px solid #eee', marginTop: 8, paddingTop: 8, fontWeight: 700 }}>
            <span>Total</span>
            <span>{money(cart.total_cents)}</span>
          </div>
        </Card>

        <Card>
          <H2>Payment method</H2>
          <Stack gap={8}>
            {methods.map((m) => (
              <label key={m.key} style={{ display: 'flex', gap: 10, alignItems: 'center', cursor: 'pointer' }}>
                <input
                  type="radio"
                  name="gateway"
                  value={m.key}
                  checked={selected === m.key}
                  onChange={(e) => setSelected(e.target.value)}
                />
                <span>{m.label}</span>
              </label>
            ))}
          </Stack>
          <div style={{ marginTop: 16 }}>
            <Slot
              name="checkout.payment_methods"
              context={{ selectedGateway: selected, clientSecret, setClientSecret }}
            />
          </div>
        </Card>

        {error && <div style={{ color: 'crimson' }}>{error}</div>}

        {!clientSecret && (
          <Button onClick={placeOrder} disabled={busy}>
            {busy ? 'Placing…' : `Place order (${money(cart.total_cents)})`}
          </Button>
        )}
      </Stack>
    </>
  );
}
