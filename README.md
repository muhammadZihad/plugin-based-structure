# Arc — Modular E‑Commerce Prototype

A runnable proof of the modular‑monolith e‑commerce architecture described in [`docs/platform-architecture.md`](docs/platform-architecture.md). A Laravel **engine** + Next.js **storefront**, extended by independently versioned **modules** that plug in through contracts, registries, hook/filter buses, and frontend slots — without the engine ever knowing the module exists.

---

## Table of contents

1. [Quickstart](#quickstart)
2. [What it does today](#what-it-does-today)
3. [Repository layout](#repository-layout)
4. [How a request flows](#how-a-request-flows)
5. [Extension mechanisms (what modules plug into)](#extension-mechanisms-what-modules-plug-into)
6. [The shipped modules](#the-shipped-modules)
7. [Configuring the external integrations](#configuring-the-external-integrations)
8. [Validate the architecture](#validate-the-architecture)
9. [Toggle a module on/off](#toggle-a-module-onoff)
10. [Add your own module — step by step](#add-your-own-module--step-by-step)
11. [Troubleshooting](#troubleshooting)
12. [Architecture map](#architecture-map)
13. [Not in scope](#not-in-scope)

---

## Quickstart

**Prerequisites:** PHP 8.3, Composer 2, Node 20+, npm. macOS or Linux. SQLite is used out of the box — no DB server needed.

```bash
# Clone, then from arc/:
cd app-host
composer install
php artisan migrate --force        # creates engine tables + each module's tables
php artisan db:seed --force        # 4 sample products
php artisan serve --port=8000      # API at http://localhost:8000

# In a second terminal, from arc/:
cd storefront
npm install
npm run dev                        # storefront at http://localhost:3000
```

Open <http://localhost:3000>. You can place an end‑to‑end Cash‑on‑Delivery order with zero external configuration. To enable Stripe or Google login, see [Configuring the external integrations](#configuring-the-external-integrations).

---

## What it does today

A small but complete commerce loop:

- **Products** — list + detail, seeded with 4 sample SKUs.
- **Cart** — token‑based (no login required), add / remove items, totals.
- **Auth** — email + password registration & login (engine default), Google OAuth (via `auth-google` module).
- **Shipping address** — captured before checkout (via `shipping-address` module), shown as a section on the checkout page.
- **Checkout** — choose a payment method discovered from the gateway registry. Engine ships **Cash on Delivery** as the default; `payment-stripe` module adds **Stripe** test‑mode card payments.
- **Confirmation modal** — a "Are you sure?" modal before order placement (via `checkout-confirm` module).
- **Order** — order state machine `pending → pending_payment → paid → fulfilled` (+ `cancelled`, `refunded`). Stripe webhooks flip the order to `paid`.
- **Per‑module observability** — boot log line lists the resolved `{engine version, [module@version, …]}` so you can see at a glance what composition is running.

---

## Repository layout

```
arc/
├── docs/
│   └── platform-architecture.md            # the architecture being validated
│
├── engine/                                  # acme/engine — Composer package (the core)
│   ├── src/
│   │   ├── Engine.php                       # VERSION constant
│   │   ├── ModuleRuntime/                   # discover → validate → topo-sort → boot
│   │   ├── Support/Hook.php                 # WP-style action/filter bus over Laravel events
│   │   ├── Contracts/                       # PaymentGatewayContract, AuthProviderContract
│   │   ├── Registries/                      # singletons modules register into
│   │   ├── Payments/CashOnDeliveryGateway.php   # engine default
│   │   ├── Auth/{User, EmailPasswordProvider, AuthManager}.php
│   │   ├── Domain/{Products, Cart, Orders}/ # entities + services + state machine
│   │   ├── Http/{Controllers, Resources, Requests}/
│   │   └── Providers/EngineServiceProvider.php
│   ├── database/migrations/                 # engine-owned tables only
│   └── routes/api.php
│
├── modules/
│   ├── payment-stripe/                      # adds Stripe gateway + webhook + stripe_payment_intents table
│   ├── auth-google/                         # adds Google OAuth via Socialite
│   ├── checkout-confirm/                    # confirmation modal before placing an order
│   └── shipping-address/                    # address form before checkout, shown on checkout
│
├── app-host/                                # the Laravel app that hosts the engine + modules
│   ├── composer.json                        # path-repo links to engine/ and each module/
│   ├── modules.enabled.json                 # "client manifest" — which modules to boot
│   ├── bootstrap/app.php                    # adds CORS middleware
│   └── (standard Laravel skeleton)
│
├── storefront/                              # Next.js 14 App Router
│   ├── package.json
│   ├── modules.registry.ts                  # which frontend modules to compose in this build
│   ├── tsconfig.json                        # path aliases for @acme/sdk, @acme/ui, modules
│   ├── app/                                 # pages
│   │   ├── layout.tsx                       # imports modules.registry; renders <Slot name="app.root" />
│   │   ├── page.tsx, product/[id], cart, login, login/callback, order/[id], order/pending
│   │   ├── checkout/page.tsx                # renders payment slot + checkout.sections slot
│   │   └── shipping-address/page.tsx        # 1-line wrapper around AddressPage from the module
│   └── src/
│       ├── sdk/                             # @acme/sdk: apiClient, register(), <Slot/>, filter()
│       ├── ui/                              # @acme/ui: Button, Input, Card, Stack, money(), H1, H2
│       └── modules/                         # per-module frontend code, mapped via tsconfig paths
│           ├── payment-stripe/, auth-google/, checkout-confirm/, shipping-address/
│
├── verify-architecture.sh                   # 6 architectural assertions
└── README.md                                # this file
```

---

## How a request flows

The engine and all enabled modules boot inside the same Laravel process (modular monolith — one image per client). On `php artisan serve`:

1. Laravel discovers and registers `Acme\Engine\Providers\EngineServiceProvider` (declared in `engine/composer.json` via `extra.laravel.providers`).
2. `EngineServiceProvider::register()` creates two singletons — `PaymentGatewayRegistry` and `AuthProviderRegistry` — and registers the engine defaults (`cod`, `password`) into them. It also binds the `ModuleRuntime` singleton.
3. `EngineServiceProvider::boot()` loads engine routes + migrations, then calls `ModuleRuntime::boot()`.
4. `ModuleRuntime::boot()`:
   - Reads `app-host/modules.enabled.json` (the "client manifest" — list of module names).
   - For each enabled module: loads `modules/<name>/module.json`, validates `engine` SemVer range against `Engine::VERSION` (refuses if it doesn't match — see [validation §5](#validate-the-architecture)).
   - Topologically sorts by `dependencies` (none in this prototype, but the algorithm is in `engine/src/ModuleRuntime/DependencyGraph.php`).
   - Calls `app->register(<ProviderClass>)` for each module in order.
5. Each module's service provider does its thing — registers a gateway into the engine's registry, loads its own routes + migrations, etc. The engine never imports a module class; modules only import engine **contracts** and **registries**.
6. Boot log line:
   ```
   [engine] boot complete {"engine":"0.1.0","modules":["payment-stripe@0.1.0","auth-google@0.1.0","checkout-confirm@0.1.0","shipping-address@0.1.0"]}
   ```

On the frontend (Next.js dev / build):

1. `storefront/app/layout.tsx` imports `../modules.registry.ts`.
2. `modules.registry.ts` imports each enabled frontend module (`@acme/payment-stripe`, etc.). Those imports run module side effects — `register(...)` calls that add components to slots, and `onFilter(...)` calls that subscribe to filter hooks.
3. Pages render `<Slot name="checkout.payment_methods" />` etc.; the slot iterates the registry and renders all contributions in priority order.
4. Pages call `await filter('cart.checkout_href', '/checkout', ctx)` etc. to let modules transform values just before they're used.

---

## Extension mechanisms (what modules plug into)

| Surface | Where | What it's for | Example |
|---|---|---|---|
| **PHP contracts** | `engine/src/Contracts/` | The interface a module implements to participate in a registry. | `PaymentGatewayContract`, `AuthProviderContract` |
| **PHP registries** | `engine/src/Registries/` | Singleton collections the engine iterates at request time. | `PaymentGatewayRegistry`, `AuthProviderRegistry` |
| **PHP hook bus** | `engine/src/Support/Hook.php` | WordPress-style `action` + `filter` on top of Laravel events. | `Hook::action('order.created', $order)` |
| **Frontend slots** | `storefront/src/sdk/Slot.tsx` | React components rendered in named places. | `<Slot name="checkout.payment_methods" />` |
| **Frontend filters** | `storefront/src/sdk/filters.ts` | Async value transformation just before a user action. | `await filter('cart.checkout_href', '/checkout', ctx)` |

Defined slot names: `checkout.payment_methods`, `auth.login_providers`, `product.tabs`, `app.root`, `checkout.sections`.
Defined filter names: `checkout.confirm_place_order`, `cart.checkout_href`.

The list grows as modules need new extension points — you add a new `SlotName` / `FilterName` value, render `<Slot>` / call `filter()` from the engine code, and the new surface is available for any module.

---

## The shipped modules

### `payment-stripe` (full‑stack)
Adds Stripe to the checkout. Owns `stripe_payment_intents` table. Backend `StripeGateway` implements `PaymentGatewayContract`, registers as key `'stripe'` into `PaymentGatewayRegistry`. Webhook controller at `POST /api/modules/stripe/webhook` verifies signatures and transitions the order on `payment_intent.succeeded`. Frontend `StripeCheckoutPanel` registers into `checkout.payment_methods` slot and uses `@stripe/react-stripe-js`.

### `auth-google` (full‑stack)
Adds Google OAuth. Backend uses Laravel Socialite; redirect & callback controllers at `GET /api/modules/google/{redirect,callback}`. Resolves a verified Google profile, then calls `AuthManager::resolveAndIssueToken` (engine surface) to find/create the user + issue a Sanctum token. Frontend `GoogleLoginButton` registers into `auth.login_providers` slot.

### `checkout-confirm` (frontend‑only)
Subscribes to the `checkout.confirm_place_order` filter; renders a confirmation modal listing items + total + selected gateway with Cancel / "Yes, place order" buttons. Resolves the filter with the user's choice. Mounts its host component via the generic `app.root` slot. Backend provider is a stub — exists only so the runtime can validate compatibility and lockstep version it with the frontend package.

### `shipping-address` (frontend‑only)
Captures a 3‑field shipping address (Name, Street, City) before checkout. Subscribes to `cart.checkout_href` filter to redirect the cart's Checkout button to `/shipping-address` when no address is on file. Owns the address form (`AddressPage` exported from the module, route file at `storefront/app/shipping-address/page.tsx` is a 1‑line re‑export). Registers `AddressSummary` into the `checkout.sections` slot to show the saved address at the top of the checkout page.

---

## Configuring the external integrations

### Stripe (test mode)

Add to `app-host/.env`:

```
STRIPE_SECRET=sk_test_...
STRIPE_PUBLISHABLE=pk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

Restart `php artisan serve`. On `/checkout`, picking "Credit Card (Stripe)" and clicking Place Order now creates a Stripe PaymentIntent and shows the card panel below. To receive the `payment_intent.succeeded` webhook locally:

```bash
stripe listen --forward-to localhost:8000/api/modules/stripe/webhook
```

The order transitions `pending_payment → paid` when the webhook lands.

### Google OAuth

Add to `app-host/.env`:

```
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://localhost:8000/api/modules/google/callback
```

In your Google Cloud Console add `http://localhost:8000/api/modules/google/callback` as an authorized redirect URI. Then on `/login` click **Continue with Google**. The callback redirects to the storefront's `/login/callback?token=...&email=...` which stores the token and pushes you to `/`.

### Database (optional MySQL swap)

SQLite is the default (`app-host/database/database.sqlite`). To use MySQL:

```bash
docker run -d -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=arc -p 3306:3306 mysql:8
```

In `app-host/.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=arc
DB_USERNAME=root
DB_PASSWORD=root
```

Then `php artisan migrate:fresh --seed --force`. Same Eloquent code — only the connection string changes.

---

## Validate the architecture

```bash
bash verify-architecture.sh
```

Runs 6 assertions while the backend server is up. Output:

```
PASS  engine/src/ contains no string literals naming Stripe or Google
PASS  modules/ only touch Acme\\Engine\\Contracts, Registries, Auth\\AuthManager, Support\\Hook, and Order lifecycle
PASS  stripe_payment_intents created in modules/payment-stripe, not engine
PASS  GET /api/checkout/payment-methods exposes both cod (engine default) and stripe (module)
PASS  GET /api/auth/methods exposes both password (engine default) and google (module)
PASS  Runtime refused payment-stripe when its engine range was widened to ^9.0
6 passed, 0 failed
```

Assertion #6 actually edits `modules/payment-stripe/module.json` to require `engine: ^9.0`, runs `artisan about`, observes the runtime refuses to boot with `IncompatibleModuleException`, and restores the file. That single test exercises the heart of the upgrade‑safety system.

---

## Toggle a module on/off

The prototype's "client manifest" is `app-host/modules.enabled.json`:

```json
{
  "client": "prototype",
  "engine": "0.1.0",
  "modules": [
    "payment-stripe",
    "auth-google",
    "checkout-confirm",
    "shipping-address"
  ]
}
```

Remove `"payment-stripe"` from the array, restart `php artisan serve`, reload `/checkout` → Stripe is gone, COD remains. Also remove the matching `import '@acme/payment-stripe'` from `storefront/modules.registry.ts` to drop the frontend bits.

This is exactly the architecture doc's "graceful disable" — the engine falls back to defaults and the store stays up.

---

## Add your own module — step by step

Imagine you want to add a `payment-razorpay` module. The steps mirror what every module here did:

**1. Create the directory:**

```
modules/payment-razorpay/
├── composer.json
├── module.json
├── src/
│   ├── PaymentRazorpayServiceProvider.php
│   └── Gateways/RazorpayGateway.php
├── database/migrations/         # if you need module-owned tables
└── routes/api.php                # if you have webhook / module-specific routes
```

**2. `composer.json`** — declares the package + which Laravel provider to autoregister (which we then *disable* from auto-discovery in app-host, since `ModuleRuntime` is in charge):

```json
{
    "name": "acme/payment-razorpay",
    "version": "0.1.0",
    "type": "library",
    "require": { "php": "^8.2", "acme/engine": "^0.1" },
    "autoload": { "psr-4": { "Acme\\PaymentRazorpay\\": "src/" } },
    "extra": { "laravel": { "providers": ["Acme\\PaymentRazorpay\\PaymentRazorpayServiceProvider"] } }
}
```

**3. `module.json`** — the runtime contract:

```json
{
  "name": "payment-razorpay",
  "version": "0.1.0",
  "title": "Razorpay Payments",
  "engine": "^0.1",
  "provider": "Acme\\PaymentRazorpay\\PaymentRazorpayServiceProvider",
  "dependencies": {},
  "provides": ["payment.gateway:razorpay"],
  "frontend": { "package": "@acme/payment-razorpay", "version": "0.1.0" }
}
```

**4. Service provider** — register a gateway implementing the engine's contract:

```php
final class PaymentRazorpayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(\Acme\Engine\Registries\PaymentGatewayRegistry::class)
            ->register('razorpay', RazorpayGateway::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
```

`RazorpayGateway` implements `Acme\Engine\Contracts\PaymentGatewayContract`. That's the entire backend contract — no engine code touched.

**5. Wire into `app-host`:**

In `app-host/composer.json`:

```json
"require": { ..., "acme/payment-razorpay": "*" },
"repositories": [
  ...,
  { "type": "path", "url": "../modules/payment-razorpay", "options": { "symlink": true } }
],
"extra": {
  "laravel": {
    "dont-discover": [..., "acme/payment-razorpay"]
  }
}
```

Add `"payment-razorpay"` to `app-host/modules.enabled.json`. Then:

```bash
cd app-host && composer update
php artisan migrate --force      # picks up new module migrations
php artisan serve
```

The boot log will now include `payment-razorpay@0.1.0`, and `GET /api/checkout/payment-methods` will list it.

**6. (Optional) Frontend half:**

Add `storefront/src/modules/payment-razorpay/index.tsx`:

```tsx
'use client';
import { register } from '@acme/sdk';
import { RazorpayPanel } from './RazorpayPanel';
register({ slot: 'checkout.payment_methods', id: 'razorpay', component: RazorpayPanel, priority: 30 });
```

Add a path alias in `storefront/tsconfig.json`:

```json
"paths": { ..., "@acme/payment-razorpay": ["./src/modules/payment-razorpay/index"] }
```

Add the import in `storefront/modules.registry.ts`:

```ts
import '@acme/payment-razorpay';
```

Restart `npm run dev`. Done.

---

## Troubleshooting

- **`composer update` complains about engine constraint** → make sure `modules/<your-module>/composer.json` requires `acme/engine: ^0.1` (current engine version) and `app-host/composer.json` has the path repo entry.
- **Module not booting** → check `app-host/storage/logs/laravel.log` for an `[engine]` line. `IncompatibleModuleException` → the `engine` field in `module.json` doesn't satisfy the running `Engine::VERSION`.
- **Frontend module's `register()` not running** → it must be imported from `storefront/modules.registry.ts` so its side effects fire on app load. Also add the path alias in `tsconfig.json`.
- **Stripe panel says "Loading Stripe…" forever** → `STRIPE_PUBLISHABLE` is not set in `app-host/.env`, or `php artisan config:clear` is needed after editing `.env`.
- **CORS errors in browser** → app-host's `bootstrap/app.php` appends a permissive CORS middleware; if you changed it, ensure `Origin` is reflected back.
- **Migrations don't pick up a new module table** → `ModuleRuntime` registers each module's `database/migrations` path with the migrator. Make sure the path exists; if you added it after artisan started, restart.
- **Address page 404** → the route file at `storefront/app/shipping-address/page.tsx` must exist (it's a 1-line re-export from `@acme/shipping-address`). Next.js App Router needs the file on disk to register the URL.

---

## Architecture map

| Architecture claim (from `docs/platform-architecture.md`) | Where it lives in this prototype |
|---|---|
| Module Runtime (discover → validate → topo-sort → boot) | `engine/src/ModuleRuntime/ModuleRuntime.php` |
| Manifest (`module.json`) with `engine` SemVer range | `modules/*/module.json` |
| Contract + Registry pattern | `engine/src/Contracts/`, `engine/src/Registries/` |
| Engine's default gateway/provider | `engine/src/Payments/CashOnDeliveryGateway.php`, `engine/src/Auth/EmailPasswordProvider.php` |
| Module registers into engine registry | `modules/*/src/*ServiceProvider.php` |
| Module owns its tables | `modules/payment-stripe/database/migrations/...` |
| Hook bus (action + filter) on backend | `engine/src/Support/Hook.php` |
| Order state machine | `engine/src/Domain/Orders/OrderStateMachine.php` |
| Frontend slot system | `storefront/src/sdk/Slot.tsx`, `registry.ts` |
| Frontend filter bus | `storefront/src/sdk/filters.ts` |
| Frontend module composition (the "codegen" output) | `storefront/modules.registry.ts` |
| Client manifest (which modules boot) | `app-host/modules.enabled.json` |
| Boot-time SemVer compat enforcement | `ModuleRuntime::boot()` + `Composer\Semver\Semver::satisfies` |

---

## Not in scope

The architecture doc also covers polyrepo split, private Composer/npm registries, per‑client Docker images, CI matrix automation, contract‑test pipelines, and staged‑upgrade tooling. Those are *operational* concerns around the same core that's proven here. Per the prototype's brief, this repo focuses on the **runtime architecture** — once that's sound, the CI/CD layer is straightforward to add on top.
