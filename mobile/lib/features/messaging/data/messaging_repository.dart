// MessagingRepository: the M14 wire surface (messaging.md). Every request body
// is wrapped in the `{ "data": { ... } }` envelope the API requires (verified
// against the live seeded server). Reads localize nothing; the UI localizes.
//
// The F1 ApiClient handles the Bearer + X-Estate-Id headers, the `data`/`meta`
// envelope parse, and the canonical error mapping, so this layer only shapes the
// M14 paths and bodies. Sends attach an Idempotency-Key via `idempotent: true`.
import 'package:dio/dio.dart';

import '../../../api/api_client.dart';
import '../../../api/api_error.dart';
import '../../../api/envelope.dart';
import '../models/channel.dart';
import '../models/message.dart';
import '../models/results.dart';

class MessagingRepository {
  MessagingRepository(this._client);

  final ApiClient _client;

  /// Runs a raw dio call (used where the F1 ApiClient has no passthrough for a
  /// caller-chosen Idempotency-Key or the PUT verb) and maps failures to the
  /// same canonical [ApiException] every other call site branches on. The auth
  /// interceptor still attaches Bearer + X-Estate-Id on the shared dio.
  Future<Response<dynamic>> _raw(Future<Response<dynamic>> Function() run) async {
    try {
      return await run();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  // ---- Channels -----------------------------------------------------------

  /// GET /channels: my channels with unread counts. Also the 30s badge poll.
  Future<List<Channel>> listChannels() async {
    final ApiListResponse<Channel> res =
        await _client.getList<Channel>('/channels', Channel.fromJson);
    return res.data;
  }

  /// GET /channels/{id}: detail with my membership role and settings.
  Future<Channel> channel(int channelId) async {
    final ApiResponse<Channel> res =
        await _client.getObject<Channel>('/channels/$channelId', Channel.fromJson);
    return res.data;
  }

  // ---- Messages: history + delta -----------------------------------------

  /// GET /channels/{id}/messages?cursor= : descending history page.
  Future<ApiListResponse<Message>> history(int channelId, {String? cursor}) {
    final Map<String, dynamic> query = <String, dynamic>{'cursor': ?cursor};
    return _client.getList<Message>(
      '/channels/$channelId/messages',
      Message.fromJson,
      query: query,
    );
  }

  /// GET /channels/{id}/messages?after_id= : ascending live tail (8s poll).
  Future<List<Message>> delta(int channelId, {required int afterId}) async {
    final ApiListResponse<Message> res = await _client.getList<Message>(
      '/channels/$channelId/messages',
      Message.fromJson,
      query: <String, dynamic>{'after_id': afterId},
    );
    return res.data;
  }

  // ---- Send (IDEMPOTENT) --------------------------------------------------

  /// POST /channels/{id}/messages with an Idempotency-Key. [idempotencyKey] is
  /// the client key that also stamps the optimistic bubble so a replay
  /// reconciles to the same row. Structured [mentions] carry user ids only.
  Future<SendResult> send(
    int channelId, {
    required String body,
    required String idempotencyKey,
    int? replyToId,
    List<int> mentionUserIds = const <int>[],
    bool everyone = false,
    List<String> attachmentTokens = const <String>[],
  }) async {
    final Map<String, dynamic> data = <String, dynamic>{
      'body': body,
      'reply_to_id': ?replyToId,
      'mentions': <Map<String, dynamic>>[
        for (final int id in mentionUserIds) <String, dynamic>{'user_id': id},
      ],
      'everyone': everyone,
      if (attachmentTokens.isNotEmpty) 'attachments': attachmentTokens,
    };
    // Raw dio so the client-chosen Idempotency-Key stamps this send: a retry of
    // a failed/timed-out send reuses the same key and the server replays the
    // original row (meta.idempotent_replay) instead of duplicating.
    final Response<dynamic> raw = await _raw(() => _client.raw.post<dynamic>(
          '/channels/$channelId/messages',
          data: <String, dynamic>{'data': data},
          options: Options(headers: <String, dynamic>{'Idempotency-Key': idempotencyKey}),
        ));
    final ApiResponse<Message> res = parseObject<Message>(raw.data, Message.fromJson);
    final Object? dropped = res.meta['dropped_mentions'];
    return SendResult(
      message: res.data,
      idempotentReplay: res.isIdempotentReplay,
      droppedMentions: <int>[
        if (dropped is List)
          for (final Object? d in dropped)
            if (d is num) d.toInt() else if (d is Map && d['user_id'] is num) (d['user_id'] as num).toInt(),
      ],
    );
  }

  // ---- Edit / delete / report --------------------------------------------

  /// PATCH /messages/{id}: edit within the 15-min window. Throws ApiException
  /// with code conflict (409) when the window has closed (server-enforced).
  Future<Message> edit(int messageId, {required String body}) async {
    final ApiResponse<Message> res = await _client.patch<Message>(
      '/messages/$messageId',
      Message.fromJson,
      body: <String, dynamic>{'data': <String, dynamic>{'body': body}},
    );
    return res.data;
  }

  /// DELETE /messages/{id}: author soft-delete (renders "message deleted").
  Future<void> deleteMessage(int messageId) =>
      _client.delete('/messages/$messageId');

  /// POST /messages/{id}/report: feeds moderation + AI triage.
  Future<void> report(int messageId, {required String reason}) => _client.postVoid(
        '/messages/$messageId/report',
        body: <String, dynamic>{'data': <String, dynamic>{'reason': reason}},
      );

  // ---- Reactions ----------------------------------------------------------

  /// POST /messages/{id}/reactions: add (or re-toggle) a fixed-set emoji.
  Future<void> addReaction(int messageId, {required String emoji}) => _client.postVoid(
        '/messages/$messageId/reactions',
        body: <String, dynamic>{'data': <String, dynamic>{'emoji': emoji}},
      );

  /// DELETE /messages/{id}/reactions: remove the caller's own reaction.
  Future<void> removeReaction(int messageId, {required String emoji}) => _client.delete(
        '/messages/$messageId/reactions',
        body: <String, dynamic>{'data': <String, dynamic>{'emoji': emoji}},
      );

  // ---- Read pointer -------------------------------------------------------

  /// POST /channels/{id}/read: advance the last_read pointer, zero the unread.
  Future<void> advanceRead(int channelId, {required int lastReadMessageId}) => _client.postVoid(
        '/channels/$channelId/read',
        body: <String, dynamic>{'data': <String, dynamic>{'last_read_message_id': lastReadMessageId}},
      );

  // ---- Mention autocomplete (co-members only) -----------------------------

  /// GET /channels/{id}/members?search= : co-member autocomplete. A non-member
  /// 403s here (enumeration guard), surfaced honestly by the caller.
  Future<List<ChannelMember>> searchMembers(int channelId, {required String search}) async {
    final ApiListResponse<ChannelMember> res = await _client.getList<ChannelMember>(
      '/channels/$channelId/members',
      ChannelMember.fromJson,
      query: <String, dynamic>{'search': search},
    );
    return res.data;
  }

  // ---- Mute ---------------------------------------------------------------

  /// POST /channels/{id}/mute: duration 8h | 1w | forever | off. Returns the new
  /// muted_until (null when cleared).
  Future<DateTime?> mute(int channelId, {required String duration}) async {
    final ApiResponse<DateTime?> res = await _client.post<DateTime?>(
      '/channels/$channelId/mute',
      (Map<String, dynamic> json) {
        final Object? v = json['muted_until'];
        return v is String ? DateTime.tryParse(v)?.toUtc() : null;
      },
      body: <String, dynamic>{'data': <String, dynamic>{'duration': duration}},
    );
    return res.data;
  }

  // ---- Channel notification preferences (tenant-scoped sub-resource) -------
  // messaging.md documents these on /me/notification-preferences, but B8 shipped
  // them as the tenant-scoped sub-resource /me/notification-preferences/channels
  // (see docs/qa/REQUESTS.md). This client consumes the live sub-resource.

  /// GET the per-channel notify levels for the active estate.
  Future<Map<int, ChannelPrefs>> channelPreferences() async {
    final ApiResponse<Map<int, ChannelPrefs>> res = await _client.getObject<Map<int, ChannelPrefs>>(
      '/me/notification-preferences/channels',
      (Map<String, dynamic> json) {
        final Map<int, ChannelPrefs> out = <int, ChannelPrefs>{};
        final Object? channels = json['channels'];
        if (channels is Map) {
          channels.forEach((Object? k, Object? v) {
            final int? id = int.tryParse('$k');
            if (id == null || v is! Map) return;
            out[id] = ChannelPrefs(
              newMessages: (v['new_messages'] ?? 'digest_hourly').toString(),
              mutedUntil: v['muted_until'] is String
                  ? DateTime.tryParse(v['muted_until'] as String)?.toUtc()
                  : null,
            );
          });
        }
        return out;
      },
    );
    return res.data;
  }

  /// PUT one channel's new-message notify level (the sub-resource takes PUT; the
  /// F1 client has no PUT helper, so this goes through raw dio).
  Future<void> setChannelNotifyLevel(int channelId, {required String newMessages}) async {
    await _raw(() => _client.raw.put<dynamic>(
          '/me/notification-preferences/channels',
          data: <String, dynamic>{
            'data': <String, dynamic>{
              'channels': <String, dynamic>{
                '$channelId': <String, dynamic>{'new_messages': newMessages},
              },
            },
          },
        ));
  }

  // ---- Catch-up (AI, degradable) -----------------------------------------

  /// POST /channels/{id}/catch-up: AI summary of unread. Degrades to a designed
  /// ai_disabled state (HTTP 200), never an error.
  Future<CatchUpResult> catchUp(int channelId) async {
    final ApiResponse<CatchUpResult> res = await _client.post<CatchUpResult>(
      '/channels/$channelId/catch-up',
      CatchUpResult.fromJson,
      body: const <String, dynamic>{},
    );
    return res.data;
  }

  // ---- Attachment signed URL (membership-checked at issue) ----------------

  /// GET /channels/{id}/attachments/{attachment}: issue a short-TTL signed URL.
  /// A non-member 403s here too (membership is checked at issue time).
  Future<String?> attachmentUrl(int channelId, int attachmentId) async {
    final ApiResponse<String?> res = await _client.getObject<String?>(
      '/channels/$channelId/attachments/$attachmentId',
      (Map<String, dynamic> json) => (json['url'] ?? json['signed_url'])?.toString(),
    );
    return res.data;
  }
}
