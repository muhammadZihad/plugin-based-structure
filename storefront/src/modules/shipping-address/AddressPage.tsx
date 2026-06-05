'use client';
import React, { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { Card, H1, Stack, Input, Button } from '@acme/ui';
import { loadAddress, saveAddress, type ShippingAddress } from './store';

export function AddressPage() {
  const router = useRouter();
  const [form, setForm] = useState<ShippingAddress>({ name: '', line1: '', city: '' });
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const existing = loadAddress();
    if (existing) setForm(existing);
  }, []);

  function submit(e: React.FormEvent) {
    e.preventDefault();
    if (!form.name.trim() || !form.line1.trim() || !form.city.trim()) {
      setError('All fields are required.');
      return;
    }
    saveAddress(form);
    router.push('/checkout');
  }

  return (
    <>
      <H1>Shipping address</H1>
      <div style={{ maxWidth: 480 }}>
        <Card>
          <form onSubmit={submit}>
            <Stack gap={10}>
              <label style={{ fontSize: 13, color: '#444' }}>
                Full name
                <Input
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                  required
                  style={{ marginTop: 4 }}
                />
              </label>
              <label style={{ fontSize: 13, color: '#444' }}>
                Street address
                <Input
                  value={form.line1}
                  onChange={(e) => setForm({ ...form, line1: e.target.value })}
                  required
                  style={{ marginTop: 4 }}
                />
              </label>
              <label style={{ fontSize: 13, color: '#444' }}>
                City
                <Input
                  value={form.city}
                  onChange={(e) => setForm({ ...form, city: e.target.value })}
                  required
                  style={{ marginTop: 4 }}
                />
              </label>
              {error && <div style={{ color: 'crimson', fontSize: 13 }}>{error}</div>}
              <Button type="submit">Continue →</Button>
            </Stack>
          </form>
        </Card>
      </div>
    </>
  );
}
