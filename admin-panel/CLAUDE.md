# admin-panel (Refine 5 + Ant Design 5 + Vite)

## Structure

```
src/
├── App.tsx                 <Refine> setup: resources, dataProvider map, authProvider, accessControl
├── providers/
│   ├── http.ts             request()/uploadFile(): fetch wrapper, bearer token, single-flight refresh, HttpError
│   ├── data.ts             default dataProvider (auth-service /api/admin/users) + notificationsDataProvider
│   ├── catalog.ts          catalogDataProvider + typed helpers for non-CRUD endpoints (stock, images, category attributes)
│   ├── auth.ts             authProvider (login/logout/check/getIdentity)
│   ├── accessControl.ts    resource → allowed roles
│   └── constants.ts        API_URL, storage keys
├── contexts/store-scope/   selected storeId for store-scoped catalog resources
├── pages/<resource>/       list.tsx, create.tsx, edit.tsx + index.ts re-exports
├── components/<name>/index.tsx
└── types/                  API types (catalog.ts, index.ts)
```

## Rules

- File naming follows Refine style: `kebab-case/` folders with `index.tsx`, and `list` / `create` / `edit` pages.
- A new resource needs three things:
  - an entry in `resources` in `App.tsx` with a `dataProviderName` (`default` | `notifications` | `catalog`);
  - its roles in `accessControl.ts`;
  - pages under `pages/<resource>/`.
- Pages use Refine hooks (`useTable`, `useForm`, `useShow`). No `fetch` in pages.
  Non-CRUD calls get a typed helper in the relevant provider.
- Store-scoped catalog resources (categories, attributes, products) take `storeId` from `StoreScopeContext`
  via `meta.storeId`. `stores` is not scoped.
- Product price history is `components/price-history` (chart via `lightweight-charts`, themed from `ColorModeContext`).
  The edit page uses it for the chart, the quick "Set price" control and the table of changes, where a record can be
  edited or deleted. The products list has one search input for name, SKU or ID.
- Analytics is `pages/analytics` with cards in `components/analytics`, typed calls in `providers/analytics.ts` and
  `hooks/useReport.ts`. Roles: administrators and analysts.
- Errors: `http.ts` turns error responses into `HttpError`. Field `errors` for forms belong there too.
  Don't parse error bodies anywhere else.
- Dev proxy (`vite.config.ts`, port 5174). Specific prefixes must stay before `/api`:
  - `/api/notifications` → notification-service (8083);
  - `/api/catalog` and `/media` → catalog-service (8084);
  - `/api/analytics` → analytics-service (HTTPS, self-signed, 8447; in Docker `analytics-nginx`);
  - `/api` → auth nginx (8081).
- `npm run lint` and `npm run build` (`tsc && refine build`) must pass.
