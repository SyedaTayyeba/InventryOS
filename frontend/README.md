# InventoryOS — Frontend

Vite + React + TypeScript + Tailwind, wired to the full Laravel API (auth,
products, categories, suppliers, purchase orders, orders, stock movements,
reports, warehouses).

## Design direction

Warehouse-operations tool, not a generic SaaS dashboard: dark industrial
sidebar, safety-amber as the single accent color, tight border-radius, and a
monospace "shipping label" tag (`.sku-tag`) used everywhere a SKU/PO/order
number appears — the one deliberate signature element, used consistently
rather than decoratively.

## What's wired up

- **Auth** — login (workspace ID + email + password, matching the tenant-scoped
  backend), register (creates company + owner), forgot password. Token stored
  via Zustand + persisted to localStorage; attached to every request via an
  Axios interceptor; a 401 anywhere clears the session and bounces to `/login`.
- **Products** — search, low-stock filter, stock totals, SKU tags, and a
  create/edit modal (React Hook Form + Zod validation matching the backend's
  rules, including `selling_price >= cost_price`).
- **Purchase Orders** — status-filtered list, a create modal with dynamic line
  items (`useFieldArray`), submit/approve/cancel actions, and a receiving modal
  supporting partial receipt per line item.
- **Orders** — same shape in reverse: create modal, process/complete/cancel
  actions gated by role.
- **Suppliers** — list + create/edit modal.
- **Reports** — all five backend reports (inventory valuation, low stock,
  purchase trends, sales summary, warehouse performance) rendered as real
  tables from live queries.
- **Warehouses** — read-only list used to populate pickers in the forms above
  (no dedicated page yet — see below).

## What's still a shell, not finished

- No warehouses management page (create/edit/deactivate, staff assignment) —
  only a read-only `/api/warehouses` list consumed by the other forms' pickers.
- No barcode scanner UI (backend has `GET /products/barcode/{barcode}`).
- No category management UI (backend CRUD exists; the product form only reads
  categories for its dropdown).
- No pagination controls in the list pages (backend paginates; frontend
  currently just requests a large `per_page` and shows one page).

## Running it

```bash
npm install
cp .env.example .env   # point VITE_API_URL at your Laravel backend
npm run dev
```

## Verified in this build, not just written

`npm install`, `tsc --noEmit`, and `vite build` were all actually run against
this code (not just read over) before it was delivered. That process caught
three real errors along the way — an unresolved `@/` import alias in
`vite.config.ts`, an unused import, and a `.shape` access on a
`ZodEffects`-wrapped Zod schema that doesn't expose `.shape` the way a plain
`z.object()` does — all fixed and re-verified, not left as "should work."

Requires the Laravel backend running with Sanctum configured for SPA auth if
you deploy same-site, or bearer-token auth (what this app uses) if the
frontend is served from a different origin — see the backend README for CORS
notes.
