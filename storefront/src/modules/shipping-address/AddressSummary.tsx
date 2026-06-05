'use client';
import React, { useEffect, useState } from 'react';
import Link from 'next/link';
import { Card, H2 } from '@acme/ui';
import { loadAddress, type ShippingAddress } from './store';

export function AddressSummary() {
  const [address, setAddress] = useState<ShippingAddress | null>(null);

  useEffect(() => {
    setAddress(loadAddress());
  }, []);

  return (
    <Card>
      <div style={{ display: 'flex', alignItems: 'baseline', justifyContent: 'space-between' }}>
        <H2>Shipping to</H2>
        <Link href="/shipping-address" style={{ fontSize: 13, color: '#555' }}>
          Edit
        </Link>
      </div>
      {address ? (
        <div style={{ color: '#222', fontSize: 14, lineHeight: 1.5 }}>
          <div style={{ fontWeight: 600 }}>{address.name}</div>
          <div>{address.line1}</div>
          <div>{address.city}</div>
        </div>
      ) : (
        <div style={{ color: '#a33', fontSize: 13 }}>
          No address on file —{' '}
          <Link href="/shipping-address" style={{ color: '#a33' }}>
            add one
          </Link>
          .
        </div>
      )}
    </Card>
  );
}
