// SecureTokenStore: Sanctum and OTP tokens live ONLY in platform secure storage
// (Keychain on iOS, EncryptedSharedPreferences/Keystore on Android), never in
// plain SharedPreferences or app files (SECURITY.md F-mobile 1). Logout wipes
// everything; a logged-out app holds no token.
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// The persisted session: token, the user it belongs to, and the token's
/// Sanctum abilities (empty set = full resident token).
class StoredSession {
  const StoredSession({required this.token, required this.userId, this.abilities = const <String>{}});

  final String token;
  final int userId;
  final Set<String> abilities;

  bool get isStayerToken => abilities.any((String a) => a.startsWith('stay:'));
}

class SecureTokenStore {
  SecureTokenStore({FlutterSecureStorage? storage})
      : _storage = storage ??
            const FlutterSecureStorage(
              // Android: Keystore-backed encryption (the platform default in v10+;
              // the old encryptedSharedPreferences flag is deprecated and ignored).
              // iOS: Keychain, first-unlock accessibility.
              iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
            );

  final FlutterSecureStorage _storage;

  static const String _kToken = 'casa_token';
  static const String _kUserId = 'casa_user_id';
  static const String _kAbilities = 'casa_abilities';
  static const String _kEstateId = 'casa_estate_id';

  Future<void> save(StoredSession session) async {
    await _storage.write(key: _kToken, value: session.token);
    await _storage.write(key: _kUserId, value: '${session.userId}');
    await _storage.write(key: _kAbilities, value: session.abilities.join(','));
  }

  Future<StoredSession?> read() async {
    final String? token = await _storage.read(key: _kToken);
    final String? userId = await _storage.read(key: _kUserId);
    if (token == null || token.isEmpty || userId == null) return null;
    final String? abilities = await _storage.read(key: _kAbilities);
    return StoredSession(
      token: token,
      userId: int.tryParse(userId) ?? 0,
      abilities: (abilities == null || abilities.isEmpty)
          ? const <String>{}
          : abilities.split(',').where((String s) => s.isNotEmpty).toSet(),
    );
  }

  /// The selected estate id persists alongside the token but is not a secret; it
  /// is cleared with the token on logout so it never outlives its session.
  Future<void> saveEstateId(int? estateId) async {
    if (estateId == null) {
      await _storage.delete(key: _kEstateId);
    } else {
      await _storage.write(key: _kEstateId, value: '$estateId');
    }
  }

  Future<int?> readEstateId() async {
    final String? value = await _storage.read(key: _kEstateId);
    return value == null ? null : int.tryParse(value);
  }

  /// Wipes ALL session material. Called on logout and on user switch so cached
  /// credentials never bleed across accounts (SECURITY.md F-mobile 12).
  Future<void> wipe() async {
    await _storage.delete(key: _kToken);
    await _storage.delete(key: _kUserId);
    await _storage.delete(key: _kAbilities);
    await _storage.delete(key: _kEstateId);
  }
}
