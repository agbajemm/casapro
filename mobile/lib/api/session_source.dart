// SessionSource: the read-only view of auth state the API client needs on every
// request. The concrete implementation lives in the auth layer (it wraps the
// secure token store and the estate switcher); the API layer depends only on
// this interface so it never imports auth internals.
abstract interface class SessionSource {
  /// The current bearer token, or null when logged out.
  String? get token;

  /// The active estate id from the estate switcher, or null. Sent as
  /// `X-Estate-Id` on tenant-scoped calls only.
  int? get estateId;

  /// The Sanctum abilities the current token carries (e.g. `stay:{id}`,
  /// `me:badge`). Empty for a full-resident token (unrestricted).
  Set<String> get abilities;

  /// Attempts to re-arm the session after a 401 (e.g. a stored re-auth). Returns
  /// true if a fresh token is now available and the request may be retried.
  /// F1 default: no silent refresh, returns false so the client surfaces
  /// `unauthenticated` and the auth layer routes to login.
  Future<bool> reArm();

  /// Called when a 401 could not be recovered, so the auth layer can wipe state
  /// and route to login.
  Future<void> onUnauthenticated();
}

/// A logged-out stand-in used before sign-in and in tests.
class AnonymousSession implements SessionSource {
  const AnonymousSession();

  @override
  String? get token => null;

  @override
  int? get estateId => null;

  @override
  Set<String> get abilities => const <String>{};

  @override
  Future<bool> reArm() async => false;

  @override
  Future<void> onUnauthenticated() async {}
}
