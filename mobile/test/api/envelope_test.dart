import 'package:casapro_app/api/envelope.dart';
import 'package:casapro_app/api/idempotency.dart';
import 'package:casapro_app/api/models/user.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('parseObject', () {
    test('extracts data and meta', () {
      final ApiResponse<User> res = parseObject<User>(
        <String, dynamic>{
          'data': <String, dynamic>{'id': 7, 'name': 'Ada', 'email': 'a@b.com'},
          'meta': <String, dynamic>{'idempotent_replay': true},
        },
        User.fromJson,
      );
      expect(res.data.id, 7);
      expect(res.data.name, 'Ada');
      expect(res.isIdempotentReplay, isTrue);
    });
  });

  group('parseList', () {
    test('extracts a list and cursor pagination', () {
      final ApiListResponse<User> res = parseList<User>(
        <String, dynamic>{
          'data': <dynamic>[
            <String, dynamic>{'id': 1, 'name': 'A', 'email': 'a@b.com'},
            <String, dynamic>{'id': 2, 'name': 'B', 'email': 'b@b.com'},
          ],
          'meta': <String, dynamic>{'next_cursor': 'abc', 'per_page': 25, 'unread_count': 3},
        },
        User.fromJson,
      );
      expect(res.data.length, 2);
      expect(res.nextCursor, 'abc');
      expect(res.perPage, 25);
      expect(res.unreadCount, 3);
      expect(res.hasMore, isTrue);
    });

    test('tolerates a missing meta', () {
      final ApiListResponse<User> res = parseList<User>(
        <String, dynamic>{'data': <dynamic>[]},
        User.fromJson,
      );
      expect(res.data, isEmpty);
      expect(res.hasMore, isFalse);
    });
  });

  group('newIdempotencyKey', () {
    test('produces a well-formed v4 UUID', () {
      final String key = newIdempotencyKey();
      expect(
        RegExp(r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$').hasMatch(key),
        isTrue,
        reason: 'got $key',
      );
    });

    test('keys are unique', () {
      final Set<String> keys = <String>{for (int i = 0; i < 200; i++) newIdempotencyKey()};
      expect(keys.length, 200);
    });
  });
}
