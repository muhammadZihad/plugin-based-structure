'use client';

export type ShippingAddress = {
  name: string;
  line1: string;
  city: string;
};

const KEY = 'storefront.shipping_address';

export function loadAddress(): ShippingAddress | null {
  if (typeof window === 'undefined') return null;
  const raw = window.localStorage.getItem(KEY);
  if (!raw) return null;
  try {
    return JSON.parse(raw) as ShippingAddress;
  } catch {
    return null;
  }
}

export function saveAddress(a: ShippingAddress): void {
  if (typeof window !== 'undefined') window.localStorage.setItem(KEY, JSON.stringify(a));
}

export function clearAddress(): void {
  if (typeof window !== 'undefined') window.localStorage.removeItem(KEY);
}
