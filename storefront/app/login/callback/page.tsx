'use client';
import React, { useEffect } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { apiClient } from '@acme/sdk';

export default function LoginCallback() {
  const router = useRouter();
  const params = useSearchParams();

  useEffect(() => {
    const token = params.get('token');
    const email = params.get('email');
    if (token) {
      apiClient.setToken(token);
      if (email) localStorage.setItem('storefront.user', email);
      router.replace('/');
    }
  }, [params, router]);

  return <div>Signing you in…</div>;
}
