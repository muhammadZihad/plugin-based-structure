'use client';
import React, { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { apiClient } from '@acme/sdk';
import { Card, H1, Stack, money } from '@acme/ui';

type Order = {
  id: number;
  status: string;
  total_cents: number;
  currency: string;
  payment_gateway: string;
  payment_reference: string | null;
  items: { sku: string; name: string; quantity: number; unit_price_cents: number }[];
};

export default function OrderPage() {
  const { id } = useParams<{ id: string }>();
  const [order, setOrder] = useState<Order | null>(null);

  useEffect(() => {
    apiClient.get<{ data: Order }>(`/api/orders/${id}`).then((r) => setOrder(r.data));
  }, [id]);

  if (!order) return <div>Loading…</div>;
  return (
    <>
      <H1>Order #{order.id}</H1>
      <Stack gap={12}>
        <Card>
          <div>Status: <strong>{order.status}</strong></div>
          <div>Payment: <strong>{order.payment_gateway}</strong> {order.payment_reference}</div>
          <div>Total: <strong>{money(order.total_cents, order.currency)}</strong></div>
        </Card>
        {order.items.map((i) => (
          <Card key={i.sku}>
            <div style={{ fontWeight: 600 }}>{i.name}</div>
            <div style={{ color: '#666', fontSize: 13 }}>{i.quantity} × {money(i.unit_price_cents)}</div>
          </Card>
        ))}
      </Stack>
    </>
  );
}
