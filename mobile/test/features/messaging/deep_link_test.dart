import 'package:casapro_app/core/router/route_keys.dart';
import 'package:casapro_app/features/messaging/messaging_routes.dart';
import 'package:casapro_app/features/messaging/models/reactions.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('MessagingDeepLinks', () {
    test('parses the in-app web deep link /messaging/channels/{id}?message={id}', () {
      final MessagingTarget? t = MessagingDeepLinks.fromRaw('/messaging/channels/1?message=6');
      expect(t, isNotNull);
      expect(t!.channelId, 1);
      expect(t.focusMessageId, 6);
      expect(t.location, '/messaging/channels/1?message=6');
    });

    test('parses a casapro:// community channel URI', () {
      final MessagingTarget? t = MessagingDeepLinks.fromRaw('casapro://community/channel/8');
      expect(t, isNotNull);
      expect(t!.channelId, 8);
      expect(t.focusMessageId, isNull);
    });

    test('parses the registry route key community.channel with params', () {
      final MessagingTarget? t = MessagingDeepLinks.fromRouteKey(
        RouteKey.communityChannel,
        <String, String>{'id': '3', 'message': '99'},
      );
      expect(t, isNotNull);
      expect(t!.channelId, 3);
      expect(t.focusMessageId, 99);
    });

    test('returns null for a non-messaging deep link (caller falls back)', () {
      expect(MessagingDeepLinks.fromRaw('/money/invoices/55'), isNull);
      expect(MessagingDeepLinks.fromRaw(''), isNull);
      expect(MessagingDeepLinks.fromRouteKey(RouteKey.badgeMine, const <String, String>{}), isNull);
    });

    test('the surface owns the community.channel registry key', () {
      expect(MessagingDeepLinks.routeKey, RouteKey.communityChannel);
    });
  });

  group('ReactionEmoji fixed v1 set', () {
    test('is exactly the six documented emoji in order', () {
      expect(
        ReactionEmoji.values.map((ReactionEmoji e) => e.wire).toList(),
        <String>['thumbs_up', 'heart', 'clap', 'laugh', 'sad', 'fire'],
      );
    });

    test('maps a wire token to a glyph and back', () {
      expect(ReactionEmoji.fromWire('fire'), ReactionEmoji.fire);
      expect(ReactionEmoji.fromWire('nope'), isNull);
      expect(ReactionEmoji.glyphFor('unknown_future_emoji'), 'unknown_future_emoji');
    });
  });
}
