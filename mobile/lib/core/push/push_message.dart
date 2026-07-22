// Push data model (docs/api/push.md Section 3, ADDENDUM_B B4). A push arrives as
// an FCM data message: a redaction-safe [content] title/body set by the server
// template, plus a [data] map carrying the `route` deep link, `estate_id`,
// `category`, `collapse_key` and `notification_id`. The client never renders more
// than the template copy (B3 redaction rule).
library;

/// The Addendum B category set (B4). Fixed and server-authoritative.
enum PushCategory {
  access('access'),
  money('money'),
  community('community'),
  operations('operations'),
  stay('stay'),
  announcements('announcements');

  const PushCategory(this.wire);

  final String wire;

  static PushCategory? fromWire(String? wire) {
    for (final PushCategory c in PushCategory.values) {
      if (c.wire == wire) return c;
    }
    return null;
  }
}

/// OS permission verdict. `notDetermined` is the only state in which the
/// pre-permission moment may arm (SYNTHESIS 2.4: never nag a decided user).
enum PushPermission { notDetermined, granted, denied }

/// Whether the push rail can actually deliver. `inactiveNoConfig` is the correct
/// dev default (no google-services.json): the app runs fully on polling and the
/// in-app center, and no permission prompt ever fires (ADDENDUM_B B1).
enum PushAvailability { active, inactiveNoConfig, unsupported }

/// The redaction-safe title/body the server template produced. Displayed as-is;
/// full detail lives one tap away behind [PushMessage.routeKey] and the app auth.
class PushNotificationContent {
  const PushNotificationContent({required this.title, required this.body});

  final String title;
  final String body;
}

/// A single push message. [data] holds the string map FCM carries; the getters
/// pull the canonical keys documented in push.md Section 3.
class PushMessage {
  const PushMessage({this.content, this.data = const <String, String>{}});

  final PushNotificationContent? content;
  final Map<String, String> data;

  /// The registry route key (`access.gate_arrival`, `community.channel`, ...).
  String? get routeKey => data['route'];

  /// The estate context for multi-estate users, honored on tap (B4).
  String? get estateId => data['estate_id'];

  PushCategory? get category => PushCategory.fromWire(data['category']);

  String? get collapseKey => data['collapse_key'];

  String? get notificationId => data['notification_id'];

  /// The id params a deep link needs (ids only, never PII). The registry route
  /// carries the entity id in a category-specific key; the resolver reads the
  /// tolerant set (`id`, `channel_id`, `message`, `booking_id`, ...).
  Map<String, String> get params {
    final Map<String, String> out = <String, String>{};
    for (final MapEntry<String, String> e in data.entries) {
      if (e.key == 'route' ||
          e.key == 'estate_id' ||
          e.key == 'category' ||
          e.key == 'collapse_key' ||
          e.key == 'notification_id') {
        continue;
      }
      out[e.key] = e.value;
    }
    return out;
  }
}
