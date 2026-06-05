'use client';
import React, { useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { apiClient, filter } from '@acme/sdk';
import { Card, H1, Stack, money, Button } from '@acme/ui';

type CartItem = { id: number; product_id: number; name: string; quantity: number; unit_price_cents: number; line_total_cents: number };
type Cart = { token: string; items: CartItem[]; total_cents: number };

export default function CartPage() {
  const router = useRouter();
  const [cart, setCart] = useState<Cart | null>(null);

  async function goToCheckout() {
    // Any module may redirect this — default is /checkout.
    const href = await filter<string>('cart.checkout_href', '/checkout', {});
    router.push(href);
  }

  useEffect(() => {
    const token = localStorage.getItem('storefront.cart');
    if (!token) return;
    apiClient.get<{ data: Cart }>(`/api/cart?token=${token}`).then((r) => setCart(r.data));
  }, []);

  if (!cart || cart.items.length === 0) {
    return (
      <>
        <H1>Cart</H1>
        <div>Empty. <Link href="/">Browse products →</Link></div>
      </>
    );
  }

  return (
    <>
      <H1>Cart</H1>
      <Stack gap={12}>
        {cart.items.map((i) => (
          <Card key={i.id}>
            <Stack direction="row" gap={16}>
              <div style={{ flex: 1 }}>
                <div style={{ fontWeight: 600 }}>{i.name}</div>
                <div style={{ color: '#666', fontSize: 13 }}>{i.quantity} × {money(i.unit_price_cents)}</div>
              </div>
              <div style={{ fontWeight: 700 }}>{money(i.line_total_cents)}</div>
            </Stack>
          </Card>
        ))}
        <Card>
          <Stack direction="row" gap={16}>
            <div style={{ flex: 1, fontWeight: 700 }}>Total</div>
            <div style={{ fontWeight: 700 }}>{money(cart.total_cents)}</div>
          </Stack>
        </Card>
        <Button onClick={goToCheckout}>Checkout →</Button>
      </Stack>
    </>
  );
}
