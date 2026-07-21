// Local contract stand-ins (F1 requirement). When a docs/api endpoint is missing
// or drifted, file it in docs/qa/REQUESTS.md AND add a stand-in here so screens
// are never blocked. F1 hit no BLOCKING gap (login, /me, /me/estates,
// notifications, badge and wifi shapes all verified against the live API), so
// this file only carries the canned fixtures used by tests and the pattern F2+
// copies. Nothing here is wired into the live client.
//
// Pattern: expose the same shape the real endpoint returns (the envelope `data`
// node), so a screen can swap `client.getList(...)` for `MockEndpoints.estates`
// behind a flag while the real endpoint is being built, then delete the stand-in
// once the contract lands.
import '../models/estate.dart';
import '../models/notification.dart';

abstract final class MockEndpoints {
  const MockEndpoints._();

  /// Canned `GET /me/estates` data node (core.md 3.8).
  static List<EstateMembership> estates() => <EstateMembership>[
        EstateMembership.fromJson(<String, dynamic>{
          'estate_id': 1,
          'name': 'Harbor Point Residences',
          'slug': 'harbor-point',
          'type': 'high_rise',
          'roles': <String>['resident'],
        }),
      ];

  /// Canned `GET /me/notifications` data node (core.md 3.10), for empty-state
  /// and delta-merge development before a screen has live data.
  static List<NotificationItem> notifications() => <NotificationItem>[
        NotificationItem.fromJson(<String, dynamic>{
          'id': 881,
          'category': 'access',
          'title': 'Gate code used',
          'body': 'Your code for a guest was verified at Gate 1.',
          'deep_link': 'casapro://access/logs/55021',
          'read_at': null,
          'created_at': '2026-07-20T13:59:00Z',
        }),
      ];
}
