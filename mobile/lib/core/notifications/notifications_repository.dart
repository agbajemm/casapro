// Notifications repository (core.md 2.3, 3.10). NO-TENANT /me endpoints.
import '../../api/api_client.dart';
import '../../api/envelope.dart';
import '../../api/models/notification.dart';

class NotificationsRepository {
  NotificationsRepository(this._client);

  final ApiClient _client;

  /// Polled every 30s when realtime is off (CONVENTIONS.md Realtime).
  Future<int> unreadCount() async {
    final ApiResponse<int> res = await _client.getObject<int>(
      '/me/notifications/unread-count',
      (Map<String, dynamic> json) => (json['unread_count'] as num?)?.toInt() ?? 0,
      noTenant: true,
    );
    return res.data;
  }

  /// Delta list. Pass [afterId] to fetch only newer rows (ascending order).
  Future<ApiListResponse<NotificationItem>> list({int? afterId}) {
    final Map<String, dynamic> query = <String, dynamic>{};
    if (afterId != null) query['after_id'] = afterId;
    return _client.getList<NotificationItem>(
      '/me/notifications',
      NotificationItem.fromJson,
      noTenant: true,
      query: query,
    );
  }

  Future<void> markRead(int id) =>
      _client.postVoid('/me/notifications/$id/read', noTenant: true);

  Future<void> markAllRead() =>
      _client.postVoid('/me/notifications/read-all', noTenant: true);
}
