# client (storefront: React 19 + Vite + TS + MobX)

Import alias `@/` → `src/`.

## Structure

```
src/
├── api/axios.api.ts      createAxiosInstance(basePath): bearer token + single-flight refresh on 401
├── components/
│   ├── ui/               generic, data-agnostic building blocks (Button, Modal, Select...)
│   ├── layout/           Header, PageContainer, ProtectedRoute...
│   └── <feature>/        feature components (catalog/ProductCard...)
├── hooks/                useX.ts: data loading, effects, UI behaviour
├── pages/                XxxPage.tsx: route screens that compose components and hooks
├── services/             x.service.ts: one class per API area, uses apiConfig instances, returns typed data
├── store/                MobX stores (root.store.ts, user.store.ts) and StoreProvider.tsx
├── types/                API and domain types, the only place for response shapes
└── utils/                pure helpers (handleError, price, localstorage...)
```

## Rules

- Naming:
  - components: `PascalCase.tsx` (`googleButton.tsx` → `GoogleButton.tsx`);
  - hooks: `useX.ts`;
  - services: `x.service.ts` with a `PascalCase` class and a `camelCase` exported instance;
  - types: `camelCase.ts`.
- Components never call axios or services directly. Requests go service → hook or store → component.
- Every endpoint path comes from `types/pagesConfig.ts` (`apiConfig`). No hard-coded URLs in services.
- Show API errors through `utils/handleError.ts` (`getErrorMessage`). It reads `error`; field-level `errors` handling belongs there too.
- Tokens are stored only through `utils/localstorage.ts`.
- Dev proxy (`vite.config.ts`): `/api/catalog` and `/media` → catalog-service (8084), `/api/orders` → order-service
  (HTTPS, self-signed, `https://localhost:8443`; in Docker `order-nginx`), `/api/search` → search-service
  (HTTPS, `https://localhost:8444`; in Docker `search-nginx`), `/api/recommendations` → recommendation-service
  (HTTPS, `https://localhost:8448`; in Docker `recommendation-nginx`), `/api` → auth nginx.
  Keep the specific prefixes before `/api`.
- `npm run dev:docker` uses `.env.docker` (proxy to `http://localhost:8081`).
- Charts use `lightweight-charts` through `components/charts/TradingChart` (area series only, ported from
  FlipFortuneMiniApp) and `ChartRangeTabs`. Colors are in `utils/chartColors.ts`, because a canvas cannot read CSS tokens.
- Reuse `components/ui` before creating a new primitive. The UI kit is shared with the FlipFortuneMiniApp project.
- `npm run lint` and `npm run build` (`tsc -b`) must pass.
