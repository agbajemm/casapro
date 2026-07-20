# Global (non-tenant) Tables

The closed list required by PLAYBOOK Section 4.1. Any table NOT on this list
carries `estate_id` and uses the `BelongsToEstate` trait. Additions require an
orchestrator-approved DECISIONS.md entry.

| Table | Owner | Why global |
|---|---|---|
| users | B1 | One account, many estates (Section 4.5) |
| estates | B1 | The tenant root itself |
| plans | B1/HQ | Platform subscription plans |
| password_reset_tokens | framework | Keyed by email, pre-tenant |
| sessions | framework | Web session store |
| cache, cache_locks | framework | Framework infrastructure |
| jobs, job_batches, failed_jobs | framework | Queue infrastructure |
| migrations | framework | Framework infrastructure |
| personal_access_tokens | framework (Sanctum) | Token belongs to a user, not an estate |
| permissions | Spatie | Definitions are global; assignments carry estate_id (teams) |
| roles | Spatie | Carries estate_id as team key but managed by the package (sentinel 0 = HQ scope) |
| model_has_permissions, model_has_roles, role_has_permissions | Spatie | Package-managed pivots; team key column estate_id |
| network_flags | B3 | Cross-estate watchlist sharing (M2), deliberately global with due-process notes |
| webhook_events | B2 | Provider-level dedupe/idempotency store (Section 5) |
| notifications | framework | Laravel notifications table; notifiable is the user |
| leads | B7 | Marketing waitlist (Section 8), pre-tenant by nature |

Notes:
- `estate_user` is tenant-linking but carries estate_id; it is NOT on this list.
- HQ-only tables added by M0 (metering rollups etc.) default to tenant-scoped
  unless added here first.
