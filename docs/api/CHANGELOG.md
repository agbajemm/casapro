# API Contract Changelog

The contract freezes at the Phase 2 gate. Every post-freeze change requires an
orchestrator-approved entry here. Flutter agents watch this file.

| Date | Change | Origin | Approved |
|---|---|---|---|
| 2026-07-20 | Initial contract authored for M0-M13 | PLAYBOOK Section 6 | orchestrator |
| 2026-07-20 | docs/api/messaging.md added (M14: channels, messages, reactions, reports, read state, catch-up) | Addendum A (pre-freeze) | orchestrator |
| 2026-07-20 | docs/api/push.md added (device lifecycle, categories, quiet hours, payload/deep-link schema) | Addendum B (pre-freeze) | orchestrator |
| 2026-07-20 | Notification-preferences normalized to a single PUT owned by core.md; push.md PATCH removed | Drift review | orchestrator |
| 2026-07-21 | Flutter-wave clarifications: SSE done frame carries optional deep_link (CONVENTIONS); device registration upsert is keyed on device_install_id with fcm_token rotation reconciling to the same row (push.md semantics as implemented by DeviceRegistrar); /stay/{booking} checked-in response contains the composed provisioning payload (badge, gate_code with code+qr+expires_at, wifi_card, house_rules, all with visible expiry) per SYNTHESIS 2.4; canonical deep-link route registry published at docs/api/routes-registry.md (PushTemplates is source of truth). HTML /v/{token} INVALID now returns HTTP 404 with the designed page (JSON already 404), matching badge.md | Flutter drafter gap review + smoke finding | orchestrator |
| 2026-07-21 | M14 implementation routes ratified: GET /channels/{id}/attachments/{attachment} (signed URL issue), GET /messaging/attachments/{attachment}/download, console moderation surface (GET /moderation/reports, resolve, hard-delete), and channel-scope notification preferences as tenant-scoped sub-resource GET/PUT /me/notification-preferences/channels (core.md keeps the NO-TENANT base matrix; the messaging.md rows describing channel scopes on the base endpoint are superseded) | B8 request | orchestrator |
| 2026-07-21 | Reconciliation workspace endpoints ratified: GET /reconciliation/queue, POST /reconciliation/{payment}/match and /reject (accountant, throttle.default, exceptions-first per SYNTHESIS 2.4). Mandated by B2's build order; omitted from the P2 billing.md tables | B2 request | orchestrator |
| 2026-07-21 | Automation Core console surfaces ratified: GET/POST/PATCH/DELETE /automation-rules, GET /approvals, POST /approvals/{id}/approve and /deny (Policies AutomationRulePolicy/ApprovalPolicy, throttle.default, tenant-scoped, per-approval step-up where flagged). Mandated by PLAYBOOK 7A; omitted from the P2 tables | B1 request | orchestrator |
| 2026-07-20 | Security amendments (pre-freeze): stayer token ability scoping; TOTP enrollment endpoints; impersonation attribution + step-up denial; role grant endpoints; payout-account endpoints (step-up); NDPR export/anonymize endpoints; session/token listing + remote revocation; shortlet credential reveal boundary; assorted S3 idempotency/throttle/audit annotations | docs/qa/SECURITY_REVIEW_P2.md SEC-P2-01..07, 11 + S3 contract items | orchestrator |
