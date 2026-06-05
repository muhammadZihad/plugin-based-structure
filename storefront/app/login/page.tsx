'use client';
import React, { useState } from 'react';
import { useRouter } from 'next/navigation';
import { apiClient, Slot } from '@acme/sdk';
import { Card, H1, H2, Stack, Input, Button } from '@acme/ui';

export default function LoginPage() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [name, setName] = useState('');
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const path = mode === 'login' ? '/api/auth/login' : '/api/auth/register';
      const body = mode === 'login' ? { email, password } : { email, password, name };
      const res = await apiClient.post<{ token: string; user: { email: string } }>(path, body);
      apiClient.setToken(res.token);
      localStorage.setItem('storefront.user', res.user.email);
      router.push('/');
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Auth failed');
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <H1>{mode === 'login' ? 'Log in' : 'Create account'}</H1>
      <div style={{ maxWidth: 400 }}>
        <Card>
          <form onSubmit={submit}>
            <Stack gap={10}>
              {mode === 'register' && (
                <Input placeholder="Name" value={name} onChange={(e) => setName(e.target.value)} required />
              )}
              <Input
                placeholder="Email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
              <Input
                placeholder="Password"
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
              <Button type="submit" disabled={busy}>
                {busy ? 'Working…' : mode === 'login' ? 'Log in' : 'Register'}
              </Button>
              <button
                type="button"
                onClick={() => setMode(mode === 'login' ? 'register' : 'login')}
                style={{ background: 'transparent', border: 0, color: '#555', cursor: 'pointer', fontSize: 13 }}
              >
                {mode === 'login' ? 'No account? Register' : 'Have an account? Log in'}
              </button>
              {error && <div style={{ color: 'crimson', fontSize: 13 }}>{error}</div>}
            </Stack>
          </form>

          <div
            style={{
              margin: '1rem 0',
              display: 'flex',
              alignItems: 'center',
              gap: 10,
              color: '#999',
              fontSize: 12,
            }}
          >
            <div style={{ flex: 1, height: 1, background: '#eee' }} />
            OR
            <div style={{ flex: 1, height: 1, background: '#eee' }} />
          </div>

          <Stack gap={8}>
            <Slot name="auth.login_providers" />
          </Stack>
        </Card>
      </div>
    </>
  );
}
