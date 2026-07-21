// Contract DTOs for the auth + /me identity surface (core.md 3.5, 3.7).
//
// Hand-written immutable models with tolerant fromJson. F1 keeps these
// codegen-free (no build_runner step) so `flutter analyze` is deterministically
// clean; F2+ may migrate to freezed if a richer surface warrants it.
import 'json.dart';

/// The authenticated user (core.md GET /me and the login `user` node).
class User {
  const User({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.avatarUrl,
    this.locale = 'en',
    this.totpEnabled = false,
    this.totpRequired = false,
    this.isHqAdmin = false,
  });

  final int id;
  final String name;
  final String email;
  final String? phone;
  final String? avatarUrl;
  final String locale;
  final bool totpEnabled;

  /// Present on the login response; a privileged account may require TOTP.
  final bool totpRequired;
  final bool isHqAdmin;

  factory User.fromJson(Map<String, dynamic> json) => User(
        id: asInt(json['id']),
        name: asString(json['name']),
        email: asString(json['email']),
        phone: json['phone'] as String?,
        avatarUrl: json['avatar_url'] as String?,
        locale: asString(json['locale'], fallback: 'en'),
        totpEnabled: asBool(json['totp_enabled']),
        totpRequired: asBool(json['totp_required']),
        isHqAdmin: asBool(json['is_hq_admin']),
      );
}

/// The login response: a bearer token plus the user.
class AuthToken {
  const AuthToken({required this.token, required this.user});

  final String token;
  final User user;

  factory AuthToken.fromJson(Map<String, dynamic> json) => AuthToken(
        token: asString(json['token']),
        user: User.fromJson(asMap(json['user'])),
      );
}
