---
name: frontend-conventions
description: Conventions for the api-logger admin UI in frontend/ (React + Vite + Tailwind, TailAdmin template) — folder layout and import boundaries, feature modules, calling the API (openapi-fetch + generated types, JSON:API, errors), TanStack Query, auth/session, forms, taking parts from TailAdmin, tests (Vitest + MSW). Use whenever adding or changing anything under frontend/, or when an API change needs the UI types regenerated.
---

# Конвенції фронтенду (`frontend/`)

SPA на React 19 + Vite + Tailwind v4, основа — безкоштовний шаблон
[TailAdmin](https://github.com/TailAdmin/free-react-tailwind-admin-dashboard) (MIT,
`frontend/LICENSE.tailadmin.md`). Зібраний UI — статика в `public/` prod-образу; Caddy віддає її
й відповідає `index.html` на все, що не файл і не `/api`. SSR немає й не потрібен: адмінка за
логіном, без SEO.

## Структура й межі

```text
src/
├── app/            # збирання: main.tsx, routes.tsx, providers.tsx, query-client.ts
├── features/<name>/  # модуль фронту: api.ts, hooks.ts, components/, pages/, index.ts
├── layouts/        # каркаси сторінок (AuthLayout; далі AppLayout з sidebar/header)
├── lib/api/        # client.ts (openapi-fetch), errors.ts, jsonapi.ts, schema.d.ts (згенерований)
├── components/ui/  # компоненти TailAdmin — БЕЗ ЗМІН, на шаблонних шляхах
├── components/shared/, icons/, utils/, contexts/   # шаблонне + наші спільні дрібниці
└── test/           # setup, MSW-сервер, renderApp, фабрики відповідей API
```

Межі перевіряє oxlint (`no-restricted-imports` у `.oxlintrc.json`) — аналог Deptrac:

| Хто | Може імпортувати | Не може |
|---|---|---|
| `app/` | усе | — (його не імпортує ніхто) |
| `features/<x>` | своє (відносно: `./api`), спільне, інший модуль **лише** через `@/features/<y>` | `@/features/<y>/<file>`, `@/app` |
| `layouts/`, `lib/`, `components/`, `utils/`, `icons/`, `contexts/` | спільне | `@/features…`, `@/app` |
| `test/` | усе | — |

- Публічне API модуля — його `index.ts`: сторінки, guards, хуки, типи. Решта — приватне.
- Маршрути реєструє `app/routes.tsx`; модуль віддає сторінку, а не маршрут.
- Наскрізне налаштування (middleware API-клієнта, очищення кешу при виході) підключає `app/`,
  а не модуль сам собі при імпорті.

## Шаблон TailAdmin

- Беремо з шаблону лише те, що потрібно сторінці, і кладемо **на той самий шлях**
  (`src/components/ui/button.tsx` → `src/components/ui/button.tsx`), щоб імпорти
  `@/components/ui/...` працювали без правок. Файли `components/ui` не редагуємо — інакше
  наступне копіювання з шаблону затре зміни; потрібна інша поведінка → обгортка поруч.
- Іконки — по одній у `src/icons/<name>.tsx` + рядок у `src/icons/index.tsx`.
- Нові CSS-токени/утиліти — з `src/index.css` шаблону (`@theme`, `@utility`), лише ті, що
  використовуються. Класи, яких немає в темі (`text-title-md`, `text-theme-sm` у шаблоні), не
  копіювати — Tailwind їх мовчки ігнорує.
- Бренд TailAdmin (логотип, назва, тексти) не переносимо. Логотип — `components/shared/logo.tsx`.
- Шрифт Outfit — з npm (`@fontsource-variable/outfit`), не з Google Fonts.

## Виклики API

- Типи — **лише згенеровані** з OpenAPI: `make api-types` (експорт `api:openapi:export` →
  `openapi-typescript` → `src/lib/api/schema.d.ts`, комітиться). `make front-check` падає, якщо
  файл застарів. Змінив ресурс/відповідь на бекенді → `make api-types` у тому ж коміті.
- Руками інтерфейсів відповідей не пишемо. Якщо згенерований тип неточний (поле optional, хоча
  завжди є; немає `violations`) — правимо **OpenAPI на бекенді** (`#[ApiProperty(required: true)]`,
  схема у `openapi: new Operation(...)`) і фіксуємо в `ApiDocsTest`, а не обходимо в TS.
- Виклик — функція в `features/<x>/api.ts`; усе потрібне — з `@/lib/api` (index), не з окремих
  файлів `lib/api/*`:

  ```ts
  return resource(unwrap(await api.GET("/api/auth/me")));
  ```

  `unwrap()` повертає `data` або кидає `ApiError`; перевірок `if (!data)` у модулях не пишемо.
- `Accept: application/vnd.api+json` клієнт ставить сам (JSON:API — формат за замовчуванням).
  Інший формат — явно, через `MediaType`: логін (plain JSON) — `{ Accept: MediaType.Json }`, тоді
  помилки приходять як Problem Details.
- Шляхи ендпоінтів не виносимо в константи: їх типізує `schema.d.ts`, одрук не скомпілюється.
- `enum` у TypeScript не використовуємо (`erasableSyntaxOnly` у tsconfig його забороняє):
  набір значень — об'єкт `as const` + тип з нього (`MediaType`). Значення з бекенду (рівні логів,
  методи, статуси) описуються `enum` в OpenAPI й приходять згенерованим типом-об'єднанням.
- JSON:API-документ розгортаємо `resource()` / (далі `collection()`) з `lib/api/jsonapi.ts` —
  компоненти бачать `{ id, ...attributes }`, а не `data.attributes`.
- Помилка → `ApiError` (`status`, `message` з `detail`/`title`, `violations` для 422). Компоненти
  ловлять лише `ApiError`; все інше — «Could not reach the server.».

## Дані: TanStack Query

- Читання — `useQuery` у `features/<x>/hooks.ts`; зміни — `useMutation`. Ручних `useEffect` +
  `fetch` + `useState` для даних з API не пишемо.
- Ключі — фабрика в `api.ts` модуля: `authKeys.currentUser()`, далі `logKeys.list(filters)`.
- Фільтри, пагінація, вибраний запис — в URL (`useSearchParams`, розбір через zod), не в стані
  компонента: посиланням можна поділитися, «назад» працює.
- Глобальний стан (Redux/Zustand) не додаємо, поки не з'явиться стан, якого немає ні на сервері,
  ні в URL. Контексти — лише тема й поточний користувач; сесія — `features/auth/session.ts`
  (`useSyncExternalStore`).

## Сесія

- JWT з `POST /api/auth/login`; «Keep me logged in» → `localStorage`, інакше `sessionStorage`
  (вкладка). `session.start/end/token/subscribe` — єдине місце, що торкається сховища.
- `authMiddleware` (підключає `app/main.tsx`) додає `Authorization` і на `401` для нашого токена
  завершує сесію; `AppProviders` на завершенні сесії чистить кеш Query.
- Доступ — guards у маршрутах: `RequireAuth` (гість → `/signin` із `state.from`), `GuestOnly`
  (увійшов → назад на `from` або `/`). Сторінка сама не редиректить і сесію не перевіряє.
- Під `RequireAuth` користувач — `useCurrentUser()` (гарантовано є; поза guard — виняток).
- Стани сесії: `loading` → `FullPageSpinner`; `guest` → вхід; `unavailable` (мережа, 5xx; після
  2 автоповторів) → `ErrorScreen` «Cannot reach the server» з повтором, токен лишається. Із сесії
  виводить лише `401`; інші 4xx на `/me` — як гість.

## Завантаження й помилки

- Порожнього екрана не буває: очікування — `FullPageSpinner`, збій — `ErrorScreen`
  (`components/shared`). Компонент, що кинув виняток, ловить `ErrorBoundary` в `AppProviders`.

## Тема

- Дві теми, `light` (за замовчуванням) і `dark`, перемикач — `toggleTheme()`.
  `contexts/theme.ts` (контекст, `useTheme`, ключ `theme-mode`) + `theme-context.tsx` (провайдер).
  Скрипт у `<head>` `index.html` ставить клас `dark` до старту React — без спалаху світлої теми;
  змінив ключ або логіку — зміни в обох місцях.

## Форми

- react-hook-form + zod (`schema.ts` поруч із формою) + поля з `components/ui/field`.
- Клієнтська схема перевіряє лише форму вводу (обов'язкове, формат). Бізнес-правила — бекенд:
  `violations` з 422 → `setError(<поле>)`, решта (`401`, `429`) → `setError("root")` над формою.

## Код

- TypeScript strict; `any` не використовуємо. Компоненти — `function`, файли — kebab-case.
- Коментарів-пояснень у коді не пишемо (як і на бекенді); пояснення — тут і в README.
- `make front-check`: актуальність типів API, `tsc`, oxlint, Prettier. 3 попередження oxlint —
  у шаблонних `components/ui` (button, field), їх не правимо.

## Тести

Vitest + Testing Library (jsdom) + MSW; файли `*.test.ts(x)` поруч із кодом.

| Що | Як |
|---|---|
| Чиста логіка (session, утиліти, розбір фільтрів) | звичайний unit-тест |
| Сторінка / сценарій | `renderApp(path)` з `@/test/render-app` — справжні маршрути, провайдери й guards; API — MSW-обробники з `@/test/api` (`server.use(...)` у тесті) |

- Перевіряємо те, що бачить користувач (`findByRole`, `findByText`, `findByLabelText`), і
  побічні ефекти (токен у сховищі), а не виклики хуків.
- MSW з `onUnhandledFrame: "error"`: запит без обробника — падіння тесту.
- Кожна зміна поведінки — з тестом, як на бекенді. `make front-test`.

## Робочий цикл

- `make up` → UI на `http://localhost:${UI_PORT:-5173}` (Vite, hot reload; `/api` проксюється в
  `php`). npm — лише `make npm c="…"` (node_modules у Docker-томі, бінарники під Linux).
- IDE (PhpStorm) читає `frontend/node_modules` з диска: там окрема копія для хоста — `npm ci` у
  `frontend/` (Node 26) після кожної зміни `package-lock.json`. Контейнер монтує свій том поверх,
  тож копії не змішуються.
- Перед комітом: `make front-check` і `make front-test`; запропонувати повідомлення коміту, не
  комітити.
