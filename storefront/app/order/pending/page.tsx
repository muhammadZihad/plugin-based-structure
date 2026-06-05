'use client';
import React, { useEffect, useState } from 'react';
import Link from 'next/link';

export default function OrderPendingPage() {
  const [id, setId] = useState<string | null>(null);
  useEffect(() => {
    setId(sessionStorage.getItem('storefront.lastOrderId'));
  }, []);
  return (
    <div>
      <h1>Payment confirming…</h1>
      <p>
        Stripe is confirming your payment. Once the webhook fires, the order status will flip to <code>paid</code>.
      </p>
      {id && (
        <p>
          <Link href={`/order/${id}`}>Check order #{id} →</Link>
        </p>
      )}
    </div>
  );
}
