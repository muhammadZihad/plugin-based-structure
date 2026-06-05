'use client';
import React from 'react';

export function Button({
  children,
  variant = 'primary',
  ...rest
}: React.ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'ghost' }) {
  const base: React.CSSProperties = {
    padding: '0.6rem 1rem',
    borderRadius: 8,
    fontWeight: 600,
    cursor: 'pointer',
    border: '1px solid transparent',
    transition: 'transform 0.05s ease',
  };
  const styles: React.CSSProperties =
    variant === 'primary'
      ? { ...base, background: '#111', color: '#fff' }
      : { ...base, background: 'transparent', color: '#111', borderColor: '#d4d4d4' };
  return (
    <button {...rest} style={{ ...styles, ...(rest.style || {}) }}>
      {children}
    </button>
  );
}

export function Input(props: React.InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      {...props}
      style={{
        padding: '0.55rem 0.75rem',
        borderRadius: 8,
        border: '1px solid #d4d4d4',
        width: '100%',
        fontSize: 14,
        ...(props.style || {}),
      }}
    />
  );
}

export function Card({ children, style }: { children: React.ReactNode; style?: React.CSSProperties }) {
  return (
    <div
      style={{
        border: '1px solid #e5e5e5',
        borderRadius: 12,
        padding: '1.25rem',
        background: '#fff',
        ...style,
      }}
    >
      {children}
    </div>
  );
}

export function Stack({
  children,
  gap = 12,
  direction = 'column',
}: {
  children: React.ReactNode;
  gap?: number;
  direction?: 'row' | 'column';
}) {
  return <div style={{ display: 'flex', flexDirection: direction, gap }}>{children}</div>;
}

export function H1({ children }: { children: React.ReactNode }) {
  return <h1 style={{ fontSize: 28, fontWeight: 700, margin: '0 0 1rem' }}>{children}</h1>;
}

export function H2({ children }: { children: React.ReactNode }) {
  return <h2 style={{ fontSize: 20, fontWeight: 700, margin: '0 0 0.75rem' }}>{children}</h2>;
}

export function money(cents: number, currency = 'USD') {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(cents / 100);
}
