// SOS repository (access.md 2.6 / 3.7). Raising an SOS fires the estate alert
// tree (Gate Station flash, security phones, incident log). Location is optional;
// device geolocation needs a plugin not in the F1 package set (docs/qa/
// REQUESTS.md), so F2 raises without coordinates until it lands.
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../../../api/models/json.dart';
import '../../../core/config/providers.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

class SosResult {
  const SosResult({required this.sosId, required this.status, this.raisedAt});

  final int sosId;
  final String status;
  final DateTime? raisedAt;

  factory SosResult.fromJson(Map<String, dynamic> json) => SosResult(
        sosId: asInt(json['sos_id'] ?? json['id']),
        status: asString(json['status'], fallback: 'raised'),
        raisedAt: asDateTime(json['raised_at']),
      );
}

class SosRepository {
  SosRepository(this._client);

  final ApiClient _client;

  Future<SosResult> raise({String kind = 'panic', String? note}) async {
    final ApiResponse<SosResult> res = await _client.post<SosResult>(
      '/sos',
      SosResult.fromJson,
      body: <String, dynamic>{'kind': kind, if (note != null && note.isNotEmpty) 'note': note},
    );
    return res.data;
  }
}

final sosRepositoryProvider = Provider<SosRepository>(
  (Ref ref) => SosRepository(ref.watch(apiClientProvider)),
);
