'use client';
import { register, onFilter } from '@acme/sdk';
import { AddressPage } from './AddressPage';
import { AddressSummary } from './AddressSummary';
import { loadAddress } from './store';

// 1) Redirect the cart's Checkout button to the address page (only if no address yet).
onFilter<string>(
  'cart.checkout_href',
  (defaultHref) => (loadAddress() ? defaultHref : '/shipping-address'),
  { id: 'shipping-address', priority: 10 },
);

// 2) Add an address-summary card at the top of the checkout page.
register({
  slot: 'checkout.sections',
  id: 'shipping-address-summary',
  component: () => <AddressSummary />,
  priority: 10,
});

// 3) Export the page component for the route file in /app to import.
export { AddressPage };
