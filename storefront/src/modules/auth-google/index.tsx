'use client';
import React from 'react';
import { API_BASE, register } from '@acme/sdk';
import { Button } from '@acme/ui';

function GoogleLoginButton() {
  return (
    <Button
      variant="ghost"
      onClick={() => {
        window.location.href = API_BASE + '/api/modules/google/redirect';
      }}
      style={{ width: '100%' }}
    >
      Continue with Google
    </Button>
  );
}

register({
  slot: 'auth.login_providers',
  id: 'google',
  component: GoogleLoginButton,
  priority: 20,
});
