// Notification preferences (core.md / push.md `GET/PUT /me/notification-
// preferences`, NO-TENANT). Quiet-by-default is the product philosophy
// (SYNTHESIS 2.5); the resident tunes per-category alerts and a preview level.
//
// The exact envelope is owned by Core/Push; F2 parses tolerantly (a category may
// be a bool or a `{push: bool}` object) and echoes the same shape on PUT.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../../../api/models/json.dart';
import '../../../core/config/providers.dart';

/// The fixed resident categories (push.md).
const List<String> notificationCategories = <String>[
  'access',
  'money',
  'community',
  'operations',
  'announcements',
];

String notificationCategoryLabel(String c) {
  switch (c) {
    case 'access':
      return 'Access and visitors';
    case 'money':
      return 'Payments and money';
    case 'community':
      return 'Community and messages';
    case 'operations':
      return 'Maintenance and operations';
    case 'announcements':
      return 'Estate announcements';
    default:
      return c;
  }
}

class NotificationPreferences {
  const NotificationPreferences({this.categories = const <String, bool>{}, this.previewLevel = 'sender'});

  /// category name -> push enabled.
  final Map<String, bool> categories;

  /// full | sender | generic.
  final String previewLevel;

  bool enabled(String category) => categories[category] ?? true;

  NotificationPreferences copyWith({Map<String, bool>? categories, String? previewLevel}) {
    return NotificationPreferences(
      categories: categories ?? this.categories,
      previewLevel: previewLevel ?? this.previewLevel,
    );
  }

  factory NotificationPreferences.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> raw = json['categories'] is Map ? asMap(json['categories']) : json;
    final Map<String, bool> parsed = <String, bool>{};
    for (final String c in notificationCategories) {
      final Object? v = raw[c];
      if (v is bool) {
        parsed[c] = v;
      } else if (v is Map) {
        parsed[c] = asBool(v['push']);
      } else {
        parsed[c] = true;
      }
    }
    return NotificationPreferences(
      categories: parsed,
      previewLevel: asString(json['preview_level'], fallback: 'sender'),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'categories': <String, dynamic>{
          for (final MapEntry<String, bool> e in categories.entries) e.key: <String, dynamic>{'push': e.value},
        },
        'preview_level': previewLevel,
      };
}

class NotificationPrefsRepository {
  NotificationPrefsRepository(this._client);

  final ApiClient _client;

  Future<NotificationPreferences> get() async {
    final ApiResponse<NotificationPreferences> res = await _client.getObject<NotificationPreferences>(
      '/me/notification-preferences',
      NotificationPreferences.fromJson,
      noTenant: true,
    );
    return res.data;
  }

  Future<NotificationPreferences> update(NotificationPreferences prefs) async {
    final ApiResponse<NotificationPreferences> res = await _client.patch<NotificationPreferences>(
      '/me/notification-preferences',
      NotificationPreferences.fromJson,
      body: prefs.toJson(),
      noTenant: true,
    );
    return res.data;
  }
}

final notificationPrefsRepositoryProvider = Provider<NotificationPrefsRepository>(
  (Ref ref) => NotificationPrefsRepository(ref.watch(apiClientProvider)),
);

final notificationPrefsProvider = FutureProvider.autoDispose<NotificationPreferences>((ref) {
  return ref.watch(notificationPrefsRepositoryProvider).get();
});
