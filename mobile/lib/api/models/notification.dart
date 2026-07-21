// In-app notification DTO (core.md 3.10 GET /me/notifications).
import 'json.dart';

class NotificationItem {
  const NotificationItem({
    required this.id,
    required this.category,
    required this.title,
    required this.body,
    this.deepLink,
    this.readAt,
    this.createdAt,
  });

  final int id;
  final String category;
  final String title;
  final String body;

  /// A `casapro://...` deep link resolved through the router table (F5).
  final String? deepLink;
  final DateTime? readAt;
  final DateTime? createdAt;

  bool get isUnread => readAt == null;

  factory NotificationItem.fromJson(Map<String, dynamic> json) => NotificationItem(
        id: asInt(json['id']),
        category: asString(json['category']),
        title: asString(json['title']),
        body: asString(json['body']),
        deepLink: json['deep_link'] as String?,
        readAt: asDateTime(json['read_at']),
        createdAt: asDateTime(json['created_at']),
      );

  NotificationItem copyWith({DateTime? readAt}) => NotificationItem(
        id: id,
        category: category,
        title: title,
        body: body,
        deepLink: deepLink,
        readAt: readAt ?? this.readAt,
        createdAt: createdAt,
      );
}
