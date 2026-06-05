'use client';
import React, { useEffect, useState } from 'react';
import { Elements, PaymentElement, useStripe, useElements } from '@stripe/react-stripe-js';
import { loadStripe, type Stripe } from '@stripe/stripe-js';
import { apiClient, register, API_BASE } from '@acme/sdk';
import { Button } from '@acme/ui';

let stripePromise: Promise<Stripe | null> | null = null;
async function getStripe(): Promise<Stripe | null> {
  if (!stripePromise) {
    const cfg = await apiClient.get<{ publishable_key: string }>('/api/modules/stripe/config');
    if (!cfg.publishable_key) return null;
    stripePromise = loadStripe(cfg.publishable_key);
  }
  return stripePromise;
}

type Ctx = {
  selectedGateway?: string;
  clientSecret?: string;
  setClientSecret?: (s: string) => void;
  onPay?: () => void;
};

function StripePanel({ context }: { context: Ctx }) {
  const [stripe, setStripe] = useState<Stripe | null>(null);
  useEffect(() => {
    getStripe().then(setStripe);
  }, []);
  if (context.selectedGateway !== 'stripe') return null;
  if (!stripe) return <div style={{ color: '#666', fontSize: 13 }}>Loading Stripe…</div>;
  if (!context.clientSecret)
    return <div style={{ color: '#666', fontSize: 13 }}>Click "Place Order" to initialize Stripe.</div>;
  return (
    <Elements stripe={stripe} options={{ clientSecret: context.clientSecret, appearance: { theme: 'stripe' } }}>
      <StripeForm />
    </Elements>
  );
}

function StripeForm() {
  const stripe = useStripe();
  const elements = useElements();
  const [error, setError] = useState<string | null>(null);
  const [processing, setProcessing] = useState(false);
  return (
    <div>
      <PaymentElement />
      <div style={{ marginTop: 12 }}>
        <Button
          disabled={!stripe || processing}
          onClick={async () => {
            if (!stripe || !elements) return;
            setProcessing(true);
            setError(null);
            const { error: e } = await stripe.confirmPayment({
              elements,
              confirmParams: { return_url: window.location.origin + '/order/pending' },
            });
            if (e) setError(e.message ?? 'Payment failed');
            setProcessing(false);
          }}
        >
          {processing ? 'Confirming…' : 'Confirm card payment'}
        </Button>
      </div>
      {error && <div style={{ color: 'crimson', marginTop: 8, fontSize: 13 }}>{error}</div>}
    </div>
  );
}

register({
  slot: 'checkout.payment_methods',
  id: 'stripe',
  component: StripePanel,
  priority: 20,
});
