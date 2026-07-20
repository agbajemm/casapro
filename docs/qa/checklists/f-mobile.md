# Security checklist: F-mobile (Flutter-wide: F1, F2, F3, F4, F5)

Source: docs/SECURITY.md Sections 4, 6, 10, docs/ADDENDUM_B.md B5, PLAYBOOK 8A, 8.Flutter.

1. Sanctum tokens and OTP tokens are stored in platform secure storage
   (`flutter_secure_storage`: Keychain on iOS, EncryptedSharedPreferences/Keystore on
   Android), never in plain `SharedPreferences` or app files.
2. No secret, API key, or signing material is embedded in the app bundle; a build scan
   is clean (AI, Paystack, Firebase secrets live server-side only).
3. All network calls use HTTPS; cleartext traffic is disabled (Android
   `usesCleartextTraffic=false`, iOS ATS enforced) except an explicit local-dev flavor.
4. Certificate handling: TLS validation is never disabled in release builds (no
   `badCertificateCallback` returning true); optional certificate pinning for the API
   host is behind a release flag and documented.
5. The API client always sends `Authorization: Bearer` and `X-Estate-Id` for tenant
   calls and honors the estate switcher; it never sends a token to a non-first-party
   host.
6. Token lifecycle: register the device on login and on FCM `onTokenRefresh`
   (`POST /me/devices`), and `DELETE /me/devices/{id}` plus wipe secure storage on
   logout; a logged-out app holds no token.
7. Stayer mode uses the booking-scoped OTP token and never calls resident-only
   endpoints; the app treats a `403` from an out-of-scope call as a client bug to fix,
   not to retry (aligns with SEC-P2-05).
8. The badge screen caches at most the last valid badge per active occupancy, renders
   the freshness stamp ("last valid as of ..."), and suppresses the liveness shimmer
   once stale; it purges a cached badge whose occupancy it learns is closed.
9. The public verify response is never cached offline; the server is always the
   revocation authority.
10. WiFi cards never display or cache a plaintext password before a successful reveal;
    the reveal result is held only in memory for the display session, not persisted.
11. Offline cache holds only what SYNTHESIS/PLAYBOOK allow (badge, wifi cards, latest
    access codes, last 50 messages per channel read-only), each clearly timestamped;
    no invoices, statements, or identity media are cached to disk.
12. Cached credentials (access codes, wifi cards) are stored in secure storage, are
    scoped to the current user, and are wiped on logout or user switch.
13. Deep links from push and email resolve through one `PushRouter`/router table and
    re-check membership (`estate_id` switch honored) before showing data; a link to
    another estate the user is not in does not leak.
14. Foreground push for the screen already open becomes a silent list update; no push
    body containing redacted-away detail is ever displayed beyond the template copy.
15. The push permission prompt appears only after the first meaningful event (not at
    first launch); a decline leaves the app fully functional (polling + in-app center).
16. SSE/streaming (AI concierge) is consumed over the authenticated client; partial
    stream data is rendered as text, never evaluated, and the stream closes on
    background.
17. Biometric/device-lock gate (if enabled) protects the badge and payment surfaces;
    the app does not weaken the OS lock.
18. Screenshot/screen-recording of the badge is acceptable by design (public verify is
    the trust mechanic), but the app does not expose private financial screens in the
    app switcher preview where the platform allows a privacy overlay.
19. Error and API responses are rendered as text; no server string is interpreted as
    HTML or executable; WebViews (if any, tour embeds) load only allowlisted hosts and
    disable JS bridges to native.
20. Integration tests cover token registration, tap-through deep links, non-member
    denial (messaging), stayer scope denial, and offline badge staleness behavior.
