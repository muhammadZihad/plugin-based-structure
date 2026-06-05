'use client';
import React, { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { apiClient } from '@acme/sdk';
import { Card, H1, Stack, money, Button } from '@acme/ui';

type Product = { id: number; sku: string; name: string; description: string; price_cents: number; currency: string; stock: number };

export default function ProductPage() {
  const { id } = useParams<{ id: string }>();
  const [product, setProduct] = useState<Product | null>(null);
  const [msg, setMsg] = useState('');

  useEffect(() => {
    apiClient.get<{ data: Product }>(`/api/products/${id}`).then((r) => setProduct(r.data));
  }, [id]);

  if (!product) return <div>Loading…</div>;

  async function add() {
    const cartToken = localStorage.getItem('storefront.cart') || '';
    const res = await apiClient.post<{ data: { token: string } }>('/api/cart/items', {
      cart_token: cartToken,
      product_id: product!.id,
      quantity: 1,
    });
    localStorage.setItem('storefront.cart', res.data.token);
    setMsg('Added to cart.');
  }

  return (
    <>
      <H1>{product.name}</H1>
      <Stack gap={12}>
        <Card>
          <div style={{ color: '#444' }}>{product.description}</div>
          <div style={{ color: '#999', fontSize: 12, marginTop: 8 }}>SKU {product.sku}</div>
          <div style={{ marginTop: 16, fontWeight: 700, fontSize: 18 }}>{money(product.price_cents, product.currency)}</div>
          <div style={{ marginTop: 16 }}>
            <Button onClick={add}>Add to cart</Button>
            {msg && <span style={{ marginLeft: 10, color: '#0a7', fontSize: 13 }}>{msg}</span>}
          </div>
        </Card>
      </Stack>
    </>
  );
}
