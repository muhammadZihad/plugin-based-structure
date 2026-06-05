#!/usr/bin/env bash
# Validates the five non-negotiable architectural claims from docs/platform-architecture.md §1.
# Run from arc/ root: bash verify-architecture.sh
set -u
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"
pass=0; fail=0
check() { if [[ $1 -eq 0 ]]; then echo "  PASS  $2"; pass=$((pass+1)); else echo "  FAIL  $2"; fail=$((fail+1)); fi }

echo
echo "── 1. Engine never names a specific module ─────────────"
# The only allowed mention of a module string is in the COD default class (engine's own gateway).
# Exclude comments and the engine's own default-gateway/provider classes.
hits=$(grep -rIn -E "\"stripe\"|'stripe'|\"google\"|'google'" engine/src/ 2>/dev/null \
  | grep -v -E "CashOnDelivery|EmailPassword" \
  | grep -v -E ":\\s*(//|\\*|/\\*)" || true)
[[ -z "$hits" ]]; check $? "engine/src/ contains no string literals naming Stripe or Google"
echo "$hits"

echo
echo "── 2. Modules never reach into engine internals ─────────"
# The Order entity + OrderStateMachine ARE engine public surface (modules react to order lifecycle).
# Forbidden: Engine internals — Http controllers, Cart domain, Products domain, ModuleRuntime, CashOnDelivery default.
hits=$(grep -rIn -E "use Acme\\\\Engine\\\\(Http|Domain\\\\(Cart|Products)|Payments\\\\CashOnDelivery|ModuleRuntime|Auth\\\\EmailPasswordProvider)" modules/ 2>/dev/null || true)
[[ -z "$hits" ]]; check $? "modules/ only touch Acme\\\\Engine\\\\Contracts, Registries, Auth\\\\AuthManager, Support\\\\Hook, and Order lifecycle"
echo "$hits"

echo
echo "── 3. Module-owned data lives in module-owned tables ────"
# stripe_payment_intents must be created by the payment-stripe module's migration, not the engine.
in_engine=$(grep -l "stripe_payment_intents" engine/database/migrations/*.php 2>/dev/null || true)
in_module=$(grep -l "stripe_payment_intents" modules/payment-stripe/database/migrations/*.php 2>/dev/null || true)
[[ -z "$in_engine" && -n "$in_module" ]]; check $? "stripe_payment_intents created in modules/payment-stripe, not engine"

echo
echo "── 4. Registries are the discovery mechanism ────────────"
methods=$(curl -s http://localhost:8000/api/checkout/payment-methods 2>/dev/null || echo "")
echo "$methods" | grep -q '"cod"' && echo "$methods" | grep -q '"stripe"'
check $? "GET /api/checkout/payment-methods exposes both cod (engine default) and stripe (module)"
echo "    -> $methods"

auth=$(curl -s http://localhost:8000/api/auth/methods 2>/dev/null || echo "")
echo "$auth" | grep -q '"password"' && echo "$auth" | grep -q '"google"'
check $? "GET /api/auth/methods exposes both password (engine default) and google (module)"
echo "    -> $auth"

echo
echo "── 5. Boot-time compatibility check refuses bad modules ─"
# Temporarily set the stripe module's engine range to ^9.0 and verify Laravel refuses to boot.
M=modules/payment-stripe/module.json
backup=$(cat "$M")
sed -i.bak 's/"engine": "\^0\.1"/"engine": "^9.0"/' "$M"
out=$(cd app-host && php artisan about --only=environment 2>&1 || true)
echo "$out" | grep -qi -E "requires engine \^9\.0|IncompatibleModule"
result=$?
# Restore
echo "$backup" > "$M"; rm -f "${M}.bak"
check $result "Runtime refused payment-stripe when its engine range was widened to ^9.0"

echo
echo "── Summary ──────────────────────────────────────────────"
echo "  $pass passed, $fail failed"
[[ $fail -eq 0 ]] && exit 0 || exit 1
