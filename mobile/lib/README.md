# CasaPro Mobile: F1 Foundation Inventory

This is the foundation F2, F3, F4 and F5 build on: design tokens and primitives,
the ApiClient, the token/estate stores, auth, the offline cache, and the router
shell. Import surfaces and extension points are listed here so later waves wire
in without re-reading the source. (Published in F1's first hour, like B7 did for
the web wave.)

Stack: Flutter stable (3.44 / Dart 3.12), Riverpod 3, dio, go_router,
flutter_secure_storage, hive_ce, flutter_animate. No em dashes anywhere.

## Design system (`lib/design`, one barrel: `package:casapro_app/design/design.dart`)

- Tokens mirror `resources/css/app.css` exactly.
  - `CasaPalette` / `CasaColors` (dark, light, gate) plus `CasaTheme.of(context)`
    for the active token bundle. Never write a raw hex in feature code.
  - `GlassTier` enum carries the pinned Flutter sigma (`sigma = CSS px / 2` ->
    6 / 10 / 12) and radius / shadow index. Blur ceiling is sigma 12.
  - `CasaDurations` and `CasaCurves` are the only durations / curves feature code
    may use (no bounce curve exists). `MotionConfig` / `reduceMotionProvider`
    expose the single reduce-motion flag (defaults to the OS signal via
    `MotionOsSync`, overridable by an in-app toggle).
  - `CasaFonts` / `CasaTextSizes` / `buildCasaTextTheme` (Fraunces display,
    Switzer body 18px comfortable, Spline Sans Mono for codes/amounts).
  - Accent-text policy is encoded in `AccentTextRole` + `CasaAccentText.resolve`:
    coral text on glass is not expressible; gold/jade/amber emphasis is gated to
    20px+ bold or over a scrim.
- Primitives (widget-tested): `GlassPanel` (tiers, reduce-transparency solid
  swap, auto text scrim on text-heavy tier 2/3, nested-glass drops to flat inset,
  `liveBlur` opt-in for the rare live BackdropFilter), `CasaButton` (primary /
  positive / destructive / ghost), `StatusChip` (colour + icon + word),
  `AmountText` + `formatKobo` (kobo-aware NGN), the field set (`CasaTextField`,
  `CasaOtpField`), `Skeleton` / `SkeletonLines`.
- `AmbientField`: pre-blurred gradient + two drifting glows painted once on their
  own layer, suppressed under reduce motion. Wrap a screen body in it.

## API client (`lib/api`)

- `ApiClient` (provider: `apiClientProvider`) surface:
  - `getObject<T>`, `getList<T>`, `post<T>`, `patch<T>`, `delete`, `postVoid`.
  - Flags per call: `noTenant` (suppress `X-Estate-Id` on `/auth/*` and `/me/*`),
    `isPublic` (no bearer), `idempotent` (attach a UUID `Idempotency-Key` for
    money/access mutations).
  - Envelope parsing via `parseObject` / `parseList` (`data` / `meta` /
    `next_cursor` / `unread_count`). `ApiResponse` / `ApiListResponse`.
  - Errors map to the canonical `ApiErrorCode` enum on `ApiException`
    (`validation_failed`, `unauthenticated`, ... plus `offline`). Resilient to
    both the canonical error envelope and the Laravel default validation shape.
  - `AuthInterceptor` attaches `Authorization: Bearer` + `X-Estate-Id`, never to a
    non-first-party host, and re-arms on 401 via `SessionSource`.
- `SessionSource` (impl `RiverpodSessionSource`) is the read-only auth view the
  client reads (token, estateId, abilities). F2-F5 do not touch it directly.
- DTOs (`lib/api/models`, hand-written + tolerant `fromJson`): `User`,
  `AuthToken`, `EstateMembership`, `Occupancy`, `NotificationItem`, `BadgeData`
  (+ offline caching contract), `WifiCard`. Coercion helpers in `json.dart`.
- `lib/api/mocks` is the home for local stand-ins when the contract has a gap.

## Auth (`lib/auth`)

- `authControllerProvider` (`AuthController`, state `AuthState`):
  - `bootstrap()` (call at app start), `login({email, password})`,
    `requestOtp(email)` + `verifyOtp({email, code})`, `selectEstate(id)`,
    `stepUp({method, code})`, `logout()`, `forceLogout()`.
  - `AuthState` exposes `phase` (unknown / unauthenticated / totpRequired /
    authenticated), `user`, `estates`, `estateId`, `abilities`, `isStayer`,
    `activeEstate`, `isSteppedUp`.
- `AuthRepository` wraps the auth + `/me` endpoints. Screens: `LoginScreen`,
  `OtpScreen` (single field, one-time-code autofill, auto-submit, resend timer),
  `StepUpScreen`, `EstateSwitcher`.

## Core: storage, offline, router, notifications (`lib/core`)

- Storage: `SecureTokenStore` (secure storage only; wiped on logout/user switch)
  holds the token, user id, abilities and the selected estate id.
- Offline cache: `offlineCacheProvider` (`OfflineCache`). Badge in a Hive box
  (public-verify mechanic), WiFi cards + access codes in secure storage
  (credentials). Every entry is user-scoped and timestamped (`Stamped<T>`), wiped
  on logout. `BadgeFreshness` renders the honest "last valid as of" verdict and
  suppresses liveness once stale.
- Router: `routerProvider` (go_router). `AppRoutes` locations; resident shell is
  a `StatefulShellRoute.indexedStack` with the four frames F2 fills (Home / Pay /
  Badge / More, in `tab_frames.dart`). Deep links: `RouteKey` +
  `DeepLinkResolver` mirror `docs/api/routes-registry.md`; F5 extends
  `toLocation` and adds the membership re-check.
- Notifications: `notificationsControllerProvider` polls unread-count every 30s
  and delta-merges (`after_id`). Honest empty / offline states and a last-synced
  stamp in `NotificationsScreen`.

## Composition root and config

- `lib/core/config/providers.dart` is the DI graph (config, secure store, badge
  box, offline cache, session source, api client, auth repository, auth
  controller).
- `ApiConfig.fromEnvironment()` reads `--dart-define=CASA_API_BASE`
  (default `http://127.0.0.1:8000`; Android emulator: `http://10.0.2.2:8000`).
- `main.dart` opens the Hive badge box, builds the container, runs
  `bootstrap()`, and mounts `CasaApp` (dark default theme, light supported,
  `MotionOsSync`).

## Tests

- `flutter analyze`: clean.
- `flutter test`: widget tests for every primitive plus token, API, and offline
  cache suites.
- `integration_test/foundation/resident_login_test.dart`: boots the app, logs in
  the seeded resident against the live API, lands on the shell, and confirms the
  estate switcher lists Harbor Point Residences. Runs on any device; pass
  `--dart-define=CASA_API_BASE=http://10.0.2.2:8000` for an Android emulator.

## Known gaps (see docs/qa/REQUESTS.md)

- Font binaries are not yet bundled as Flutter assets (pubspec is
  orchestrator-owned); the token layer references the families by name and falls
  back gracefully until they are registered.
- `POST /me/devices` requires an `fcm_token` F1 cannot supply (no FCM yet), so
  device registration + the logout `DELETE /me/devices/{id}` are best-effort and
  deferred to the push rail (F5 / B9).
- 422 responses use the Laravel default validation shape, not the canonical
  error envelope; the client parses both. Contract fix requested.
