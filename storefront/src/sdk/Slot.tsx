'use client';
import React from 'react';
import { getRegistry } from './registry';
import type { SlotContext, SlotName } from './types';

type Props = { name: SlotName; context?: SlotContext; fallback?: React.ReactNode };

export function Slot({ name, context = {}, fallback = null }: Props) {
  const contributions = getRegistry(name).filter((c) => !c.matches || c.matches(context));
  if (contributions.length === 0) return <>{fallback}</>;
  return (
    <>
      {contributions.map(({ id, component: C }) => (
        <C key={id} context={context} />
      ))}
    </>
  );
}
