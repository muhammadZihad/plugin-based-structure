import '../modules.registry'; // runs all module register() calls
import React from 'react';
import Link from 'next/link';
import { Slot } from '@acme/sdk';

export const metadata = { title: 'Arc Storefront', description: 'Modular e-commerce prototype' };

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body
        style={{
          fontFamily:
            '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
          margin: 0,
          background: '#fafafa',
          color: '#111',
        }}
      >
        <header
          style={{
            borderBottom: '1px solid #e5e5e5',
            background: '#fff',
            padding: '0.75rem 2rem',
            display: 'flex',
            gap: '1.5rem',
            alignItems: 'center',
          }}
        >
          <Link href="/" style={{ fontWeight: 700, textDecoration: 'none', color: '#111' }}>
            arc
          </Link>
          <Link href="/" style={{ color: '#555', textDecoration: 'none' }}>
            Products
          </Link>
          <Link href="/cart" style={{ color: '#555', textDecoration: 'none' }}>
            Cart
          </Link>
          <span style={{ flex: 1 }} />
          <Link href="/login" style={{ color: '#555', textDecoration: 'none' }}>
            Login
          </Link>
        </header>
        <main style={{ maxWidth: 920, margin: '0 auto', padding: '2rem 1.5rem' }}>{children}</main>
        <Slot name="app.root" />
      </body>
    </html>
  );
}
