// Badge repository (badge.md 2.1). All badge endpoints are NO-TENANT: the badge
// resolves from the caller's occupancy, so no X-Estate-Id is sent and Flutter can
// render the badge without first selecting an estate.
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../../../api/models/badge.dart';

class BadgeRepository {
  BadgeRepository(this._client);

  final ApiClient _client;

  /// The caller's default/active badge (badge.md 3.1).
  Future<BadgeData> myBadge() async {
    final ApiResponse<BadgeData> res =
        await _client.getObject<BadgeData>('/me/badge', BadgeData.fromJson, noTenant: true);
    return res.data;
  }

  /// One badge per active occupancy (badge.md 3.2).
  Future<List<BadgeData>> myBadges() async {
    final ApiListResponse<BadgeData> res =
        await _client.getList<BadgeData>('/me/badges', BadgeData.fromJson, noTenant: true);
    return res.data;
  }

  /// Optional client-forced token refresh (badge.md 3.4, respects the 24h floor).
  Future<BadgeData> rotate() async {
    final ApiResponse<BadgeData> res = await _client.post<BadgeData>(
      '/me/badge/rotate',
      BadgeData.fromJson,
      noTenant: true,
    );
    return res.data;
  }
}
