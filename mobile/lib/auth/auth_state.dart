// Auth state carried across the app. The router redirects on [phase]; the API
// client's SessionSource reads [token], [estateId] and [abilities] from here.
import '../api/models/estate.dart';
import '../api/models/user.dart';

enum AuthPhase {
  /// Bootstrap has not finished reading secure storage yet.
  unknown,

  /// No valid session; show login / OTP.
  unauthenticated,

  /// A privileged account logged in but must complete TOTP (core.md 3.5).
  totpRequired,

  /// Signed in with a usable token.
  authenticated,
}

class AuthState {
  const AuthState({
    this.phase = AuthPhase.unknown,
    this.token,
    this.user,
    this.estates = const <EstateMembership>[],
    this.estateId,
    this.abilities = const <String>{},
    this.steppedUpUntil,
    this.pendingTotpEmail,
  });

  final AuthPhase phase;
  final String? token;
  final User? user;
  final List<EstateMembership> estates;

  /// The active estate id from the switcher (drives X-Estate-Id).
  final int? estateId;

  /// The Sanctum abilities of the current token (empty = full resident).
  final Set<String> abilities;

  /// When the current step-up window expires (core.md 3.6), if armed.
  final DateTime? steppedUpUntil;

  /// The email awaiting TOTP completion, when [phase] is totpRequired.
  final String? pendingTotpEmail;

  bool get isAuthenticated => phase == AuthPhase.authenticated && token != null;
  bool get isStayer => abilities.any((String a) => a.startsWith('stay:'));

  /// The active membership object for the selected estate, if resolvable.
  EstateMembership? get activeEstate {
    for (final EstateMembership e in estates) {
      if (e.estateId == estateId) return e;
    }
    return estates.isNotEmpty ? estates.first : null;
  }

  bool get isSteppedUp {
    final DateTime? until = steppedUpUntil;
    return until != null && until.toUtc().isAfter(DateTime.now().toUtc());
  }

  AuthState copyWith({
    AuthPhase? phase,
    String? token,
    User? user,
    List<EstateMembership>? estates,
    int? estateId,
    Set<String>? abilities,
    DateTime? steppedUpUntil,
    String? pendingTotpEmail,
    bool clearToken = false,
    bool clearEstate = false,
  }) {
    return AuthState(
      phase: phase ?? this.phase,
      token: clearToken ? null : (token ?? this.token),
      user: clearToken ? null : (user ?? this.user),
      estates: estates ?? this.estates,
      estateId: clearEstate ? null : (estateId ?? this.estateId),
      abilities: clearToken ? const <String>{} : (abilities ?? this.abilities),
      steppedUpUntil: steppedUpUntil ?? this.steppedUpUntil,
      pendingTotpEmail: pendingTotpEmail ?? this.pendingTotpEmail,
    );
  }
}
