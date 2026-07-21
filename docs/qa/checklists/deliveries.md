# Security checklist: B10 / F6 (M15 Deliveries and Parcel Management)

Source: docs/SECURITY.md Section 17 (M15 Deliveries) plus Sections 6, 10, 11, 14,
docs/api/deliveries.md, docs/ADDENDUM_C.md C3. Q4 runs the delivery abuse pass
against these; F6 covers the mobile denial cases.

1. A delivery code is minted through the M2 engine with `purpose: delivery`,
   single-use (or bounded `max_uses` for a recurring saved vendor), short window,
   and `access_codes.code` encrypted at rest (Section 5); no bespoke code path
   exists (grep + test).
2. Delivery-code verification is uniform-time under `throttle.badge-verify`; a
   replayed, exhausted, or out-of-window code returns a deny verdict and logs
   (code-replay abuse case).
3. Entry is never automatic: verifying a `purpose: delivery` code yields
   `verdict: allow` meaning "log arrival + notify resident" only and opens no
   barrier; arrival always awaits resident approval or the resident's own standing
   drop policy (test asserts no auto-admit path).
4. A fake-courier walk-up with no code pings the unit but grants no entry;
   entry-without-approval must fail and log (Q4 fake-courier case).
5. `POST /gate/deliveries/{delivery}/handover` runs the M3 badge check:
   `badge_token` must HMAC-verify, be `ACTIVE`, belong to `receiving_occupancy_id`,
   and that occupancy must be an active registered occupant of the delivery's unit.
6. Handover to a non-occupant, an inactive/revoked badge, or an occupant of a
   different unit is rejected `403 forbidden` and writes an audit row
   (`delivery.handover_denied`) (custody-misrelease abuse case; F6 release-to-staff
   denial test).
7. When a delivery resolved to `hand_to_staff [named]`, the receiving occupancy
   must match the named occupant (or a resident-set auto-release-to-staff policy);
   a mismatched but otherwise valid occupant is still denied.
8. `release` to a named occupant validates the target is an active registered
   occupant (M1) of the delivery's unit before authorizing; a non-occupant is
   `422 validation_failed` and logged.
9. Handover is IDEMPOTENT: a replayed `Idempotency-Key` returns the original body
   with `meta.idempotent_replay: true` and never hands the parcel over twice;
   arrive and custody are likewise IDEMPOTENT with a status-advance state guard.
10. Every completed handover writes an audit row (`delivery.collected`, actor =
    guard, receiver occupancy recorded) and the immutable `delivery_events` trail
    is intact end to end (expected -> arrived -> in_custody -> collected) for
    dispute answering.
11. The walk-up unit picker (`GET /gate/deliveries/units`) returns `{id, label}`
    for the security role only and never resident names, phones, occupancy, or
    vehicle data; a resident-enumeration attempt through it exposes labels only
    (non-enumeration abuse case).
12. The guard board (`GET /gate/deliveries`) carries unit labels and delivery
    state only; `courier_phone` and resident PII never appear on the guard board.
13. `courier_phone` and waybill/tracking fields are purged 180 days after
    `collected`/close, and Parcel Snap images follow the 180-day gate-photo purge;
    the non-reversible delivery record and event trail are retained (purge-job
    test asserts fields null after the window).
14. `courier_phone` is included in the raising resident's NDPR export scope and is
    never exposed to any other resident.
15. Parcel Snap uploads use `scope: delivery_parcel`, pass the Section 10 pipeline
    (MIME sniff, re-encode, EXIF/GPS strip, private disk, short-TTL signed URL, AV
    scan by flag), and vision extraction is assistive prefill only: low confidence
    routes to manual entry, never blocks the guard, and never auto-approves entry
    or advances a state transition.
16. Without `ANTHROPIC_API_KEY` the walk-up log keeps full manual function and
    Parcel Snap shows the designed disabled state (`parcel_snap.status:
    ai_disabled`), not an error.
17. Object-level ownership holds: a resident reads, holds, and releases only their
    own unit's deliveries; saved-vendor endpoints are `/me` NO-TENANT owner-only;
    tenant delivery endpoints are covered by the isolation suite to 100%.
18. Every M15 endpoint names its Policy and throttle class in deliveries.md; gate
    endpoints are throttled (`throttle.default`, handover and locker release
    `throttle.badge-verify`); the food/perishable arrival joins the Addendum B
    urgent set and bypasses quiet hours while non-urgent delivery notices respect
    quiet hours.
