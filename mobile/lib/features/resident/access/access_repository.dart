// Access repository (access.md 2.1). Tenant-scoped (X-Estate-Id attached by the
// client from the active estate). Code creation is IDEMPOTENT (a UUID
// Idempotency-Key is attached so a retry never mints a second code).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'access_models.dart';

class AccessRepository {
  AccessRepository(this._client);

  final ApiClient _client;

  Future<List<AccessCode>> list() async {
    final ApiListResponse<AccessCode> res =
        await _client.getList<AccessCode>('/access-codes', AccessCode.fromJson);
    return res.data;
  }

  /// Mint a code (access.md 3.1). IDEMPOTENT. [schedule] is only sent for a
  /// recurring code.
  Future<AccessCode> mint({
    required AccessCodeType type,
    required String purpose,
    String? visitorName,
    String? visitorPhone,
    DateTime? startsAt,
    DateTime? endsAt,
    int? maxUses,
    Map<String, dynamic>? schedule,
  }) async {
    final Map<String, dynamic> body = <String, dynamic>{
      'type': accessTypeWire(type),
      'purpose': purpose,
      if (visitorName != null && visitorName.isNotEmpty)
        'visitor': <String, dynamic>{
          'name': visitorName,
          if (visitorPhone != null && visitorPhone.isNotEmpty) 'phone': visitorPhone,
        },
      if (startsAt != null) 'starts_at': startsAt.toUtc().toIso8601String(),
      if (endsAt != null) 'ends_at': endsAt.toUtc().toIso8601String(),
      'max_uses': ?maxUses,
      'schedule': ?schedule,
    };
    final ApiResponse<AccessCode> res = await _client.post<AccessCode>(
      '/access-codes',
      AccessCode.fromJson,
      body: body,
      idempotent: true,
    );
    return res.data;
  }

  /// Void the remaining uses of a code immediately (access.md 2.1).
  Future<void> revoke(int id) async {
    await _client.postVoid('/access-codes/$id/revoke');
  }
}
