'use client';
import React, { useEffect, useState } from 'react';
import Link from 'next/link';
import { apiClient } from '@acme/sdk';
import { Card, H1, Stack, money, Button } from '@acme/ui';

type Product = { id: number; sku: string; name: string; description: string; price_cents: number; currency: string; stock: number };

export default function Home() {
  const [products, setProducts] = useState<Product[]>([]);
  const [adding, setAdding] = useState<number | null>(null);
  const [msg, setMsg] = useState('');

  useEffect(() => {
    apiClient.get<{ data: Product[] }>('/api/products').then((r) => setProducts(r.data));
  }, []);

  async function addToCart(p: Product) {
    setAdding(p.id);
    setMsg('');
    const cartToken = localStorage.getItem('storefront.cart') || '';
    const res = await apiClient.post<{ data: { token: string } }>('/api/cart/items', {
      cart_token: cartToken,
      product_id: p.id,
      quantity: 1,
    });
    localStorage.setItem('storefront.cart', res.data.token);
    setMsg(`Added ${p.name} to cart.`);
    setAdding(null);
  }

  return (
    <>
      <H1>Products</H1>
      {msg && <div style={{ marginBottom: 16, color: '#0a7' }}>{msg}</div>}
      <Stack gap={12}>
        {products.map((p) => (
          <Card key={p.id}>
            <Stack direction="row" gap={16}>
              <div style={{ flex: 1 }}>
                <Link href={`/product/${p.id}`} style={{ textDecoration: 'none', color: '#111' }}>
                  <div style={{ fontWeight: 700, fontSize: 16 }}>{p.name}</div>
                </Link>
                <div style={{ color: '#666', fontSize: 14 }}>{p.description}</div>
                <div style={{ color: '#999', fontSize: 12, marginTop: 4 }}>SKU {p.sku} · stock {p.stock}</div>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-end', gap: 8 }}>
                <div style={{ fontWeight: 700 }}>{money(p.price_cents, p.currency)}</div>
                <Button onClick={() => addToCart(p)} disabled={adding === p.id}>
                  {adding === p.id ? 'Adding…' : 'Add to cart'}
                </Button>
              </div>
            </Stack>
          </Card>
        ))}
      </Stack>
    </>
  );
}
