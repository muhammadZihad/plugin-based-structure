# Arc — Architecture Validation Prototype

A runnable proof of the modular-monolith e-commerce architecture described in [`docs/platform-architecture.md`](docs/platform-architecture.md).

## What this proves

The architecture's central claim is: **the engine never knows about a specific module**, every extension flows through contracts and registries, and modules are versioned, isolated, swappable pieces. This prototype demonstrates exactly that, end-to-end:

- Engine (Laravel) ships with built-in **Cash on Delivery** payment and **Email + Password** auth — its defaults.
- Module `payment-stripe` adds a **Stripe** gateway by registering into `PaymentGatewayRegistry`. The engine never imports anything Stripe-specific.
- Module `auth-google` adds **Google OAuth** by registering into `AuthProviderRegistry`. Same property.
- Storefront (Next.js) renders `<Slot name="checkout.payment_methods" />` and `<Slot name="auth.login_providers" />`; each frontend module contributes into those slots via `register({...})`.
- A boot-time **SemVer compatibility check** refuses to load a module whose `engine` range doesn't match the running engine.
- Modules own their data — Stripe's `stripe_payment_intents` migration lives in the module, never in the engine.

## Layout

```
arc/
├── docs/platform-architecture.md   # the architecture being validated
├── engine/                          # acme/engine — Composer package (the core)
├── modules/
│   ├── payment-stripe/              # acme/payment-stripe + @acme/payment-stripe
│   └── auth-google/                 # acme/auth-google + @acme/auth-google
├── app-host/                        # Laravel app that hosts the engine + enabled modules
│   └── modules.enabled.json         # "client manifest" — which modules to boot
├── storefront/                      # Next.js storefront
│   └── modules.registry.ts          # which frontend modules to compose in this build
└── verify-architecture.sh           # 6 architectural assertions, all green
```

## Run it

You need PHP 8.3, Composer 2, Node 20+, and npm.

```bash
# 1) Backend
cd app-host
composer install                  # already done — engine + modules link via path repos
php artisan migrate --force       # creates engine tables AND each module's tables
php artisan db:seed --force       # 4 sample products
php artisan serve --port=8000     # API at http://localhost:8000

# 2) Storefront (in a second terminal)
cd storefront
npm install                       # already done
npm run dev                       # storefront at http://localhost:3000
```

Open http://localhost:3000.

## Try the flows

### A — Email/password + COD (zero external config)

1. Browse products on `/`.
2. Add something to the cart, go to `/cart`, then `/checkout`.
3. Pick **Cash on Delivery**, place the order. The order page shows `status: paid`, `payment_gateway: cod`.
4. Optional: register/log in at `/login` to attach the order to a user.

### B — Stripe (test mode)

Add to `app-host/.env`:

```
STRIPE_SECRET=sk_test_...
STRIPE_PUBLISHABLE=pk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

Restart `php artisan serve`. The storefront's checkout page will now show a Stripe card panel below the radio when you pick "Credit Card (Stripe)". To receive the `payment_intent.succeeded` webhook in dev:

```bash
stripe listen --forward-to localhost:8000/api/modules/stripe/webhook
```

The order transitions `pending_payment → paid` when the webhook lands.

### C — Google OAuth

Add to `app-host/.env`:

```
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://localhost:8000/api/modules/google/callback
```

In your Google Cloud Console add `http://localhost:8000/api/modules/google/callback` as an authorized redirect URI. Then on `/login` click **Continue with Google**.

## Validate the architecture

```bash
bash verify-architecture.sh
```

Output (when both servers are running):

```
PASS  engine/src/ contains no string literals naming Stripe or Google
PASS  modules/ only touch Acme\\Engine\\Contracts, Registries, Auth\\AuthManager, Support\\Hook, and Order lifecycle
PASS  stripe_payment_intents created in modules/payment-stripe, not engine
PASS  GET /api/checkout/payment-methods exposes both cod (engine default) and stripe (module)
PASS  GET /api/auth/methods exposes both password (engine default) and google (module)
PASS  Runtime refused payment-stripe when its engine range was widened to ^9.0
6 passed, 0 failed
```

The last check actually edits `modules/payment-stripe/module.json` to require `engine: ^9.0`, runs `artisan about`, observes the runtime refuses to boot, and restores the file. That single test exercises the heart of the upgrade-safety system.

## Toggle a module off (graceful degradation)

Edit `app-host/modules.enabled.json` and remove `"payment-stripe"`, then restart `php artisan serve`. Reload `/checkout`: the Stripe option disappears; COD remains as the engine's default. No code changed.

## Database

This prototype uses **SQLite** (`app-host/database/database.sqlite`) for zero-friction setup. The original plan called for MySQL — the architecture is identical, only the connection string changes. To use MySQL: `docker run -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=arc -p 3306:3306 mysql:8`, then set `DB_CONNECTION=mysql` + creds in `.env` and re-run `php artisan migrate --fresh --seed --force`.

## Architecture map

| Claim from `docs/platform-architecture.md` | Where it lives in this prototype |
|---|---|
| Module Runtime (discover → validate → topo-sort → boot) | `engine/src/ModuleRuntime/ModuleRuntime.php` |
| Manifest (`module.json`) with `engine` SemVer range | `modules/*/module.json` |
| Contract + Registry pattern | `engine/src/Contracts/`, `engine/src/Registries/` |
| Engine's default gateway/provider | `engine/src/Payments/CashOnDeliveryGateway.php`, `engine/src/Auth/EmailPasswordProvider.php` |
| Module registers into engine registry | `modules/*/src/*ServiceProvider.php` |
| Module owns its tables | `modules/payment-stripe/database/migrations/...` |
| Hook bus (action + filter) | `engine/src/Support/Hook.php` |
| Order state machine | `engine/src/Domain/Orders/OrderStateMachine.php` |
| Frontend slot system | `storefront/src/sdk/Slot.tsx`, `registry.ts` |
| Frontend module composition (the "codegen" output) | `storefront/modules.registry.ts` |
| Client manifest (which modules boot) | `app-host/modules.enabled.json` |
| Boot-time SemVer compat enforcement | `ModuleRuntime::boot()` + `Composer\Semver\Semver::satisfies` |

## Not in scope (and why)

The architecture doc also covers polyrepo split, private Composer/npm registries, per-client Docker images, CI matrix automation, contract-test pipelines, and staged-upgrade tooling. Those are *operational* concerns around the same core that's proven here. Per your instructions, this prototype focuses on the runtime architecture — once that's sound, the CI/CD layer is straightforward to add on top.
