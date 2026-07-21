# Cross-Boundary Requests

Agents: if you need a change outside your owned paths, post it here and stop that thread of work. The orchestrator answers each entry and logs the call in DECISIONS.md.

| Date | Agent | Request | Orchestrator ruling |
|---|---|---|---|
| 2026-07-21 | B7 design-lead | Mount GET /styleguide rendering Inertia page Marketing/Styleguide. | Resolved: routes/web.php mounts it (name styleguide). |
| 2026-07-21 | B7 design-lead | Add POST /api/v1/leads for the waitlist form (fields name, company, email, role in exco/developer/other, optional unit_count, honeypot "website"). | Resolved: LeadController + route live with throttle:10,1 and honeypot. Landing form payload matches. |
| 2026-07-21 | B7 design-lead | Self-host fonts: Fraunces, Switzer, Spline Sans Mono into public/fonts (initial download attempt failed, network restricted). | Resolved: orchestrator supplied three variable TTFs in public/fonts; fonts.css points at them, font-src 'self'. |
| 2026-07-21 | B7 design-lead | QA (owns e2e): run the b7 checklist item 20 Playwright security spec (full header set per SECURITY.md 1.3 + one stored/reflected XSS payload per rich-text field) and axe against /styleguide and /landing. Design system is XSS-inert (single SanitizedHtml allowlist path, verified in the styleguide's SanitizedHtml demo) and contains no inline <script>/<style> tags; React/framer-motion apply styles via CSSOM (CSP-exempt), so the nonce CSP holds. e2e is outside B7 owned paths. | Open for QA |
| 2026-07-21 | B7 design-lead | Optional: hoist a single <DesignProvider> into the Inertia root (resources/js/app.tsx, orchestrator-owned) so theme/density/text-scale/reduce-motion persist across Inertia visits. Shells and marketing pages currently self-wrap (harmless nested providers), so this is an enhancement, not a blocker. | Resolved: DesignProvider hoisted into resources/js/app.tsx root render. |
