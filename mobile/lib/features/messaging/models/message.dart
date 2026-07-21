// Message DTOs (messaging.md Section 3). Hand-written and tolerant, matching the
// F1 model convention (no codegen). The wire shape was verified against the live
// seeded API: sender {user_id,name,unit}, reply_to {id,snippet,author}, mentions
// [{user_id}|{is_everyone:true}], reactions [{emoji,count,me}], kind user|system.
import '../../../api/models/json.dart';
import 'reactions.dart';

/// Local send lifecycle for optimistic bubbles. Confirmed messages carry
/// [MessageSendState.sent]; a locally-created bubble is [pending] until the
/// server echo reconciles it, or [failed] with a retry affordance on error.
enum MessageSendState { sent, pending, failed }

/// The kind of message: an ordinary user post or a system line (joins, pins,
/// broadcast bridge). System lines render centered and muted, never as a bubble.
enum MessageKind { user, system }

MessageKind _kindFrom(Object? value) =>
    asString(value) == 'system' ? MessageKind.system : MessageKind.user;

/// The author summary carried on every message.
class MessageSender {
  const MessageSender({required this.userId, required this.name, this.unit});

  final int userId;
  final String name;

  /// The unit label (e.g. "12A"), null for staff without a unit.
  final String? unit;

  factory MessageSender.fromJson(Map<String, dynamic> json) => MessageSender(
        userId: asInt(json['user_id']),
        name: asString(json['name']),
        unit: json['unit'] as String?,
      );

  Map<String, dynamic> toJson() =>
      <String, dynamic>{'user_id': userId, 'name': name, if (unit != null) 'unit': unit};
}

/// The quoted snippet a reply renders above its body (light threading).
class ReplyRef {
  const ReplyRef({required this.id, required this.snippet, required this.author});

  final int id;
  final String snippet;
  final String author;

  factory ReplyRef.fromJson(Map<String, dynamic> json) => ReplyRef(
        id: asInt(json['id']),
        snippet: asString(json['snippet']),
        author: asString(json['author']),
      );

  Map<String, dynamic> toJson() =>
      <String, dynamic>{'id': id, 'snippet': snippet, 'author': author};
}

/// A structured mention: either a specific co-member or the @everyone marker.
/// Mentions are structured references, not parsed from free text, so authorship
/// cannot be spoofed (messaging.md Section 3).
class Mention {
  const Mention({this.userId, this.isEveryone = false});

  final int? userId;
  final bool isEveryone;

  factory Mention.fromJson(Map<String, dynamic> json) => Mention(
        userId: asIntOrNull(json['user_id']),
        isEveryone: json['is_everyone'] == true,
      );

  Map<String, dynamic> toJson() => isEveryone
      ? <String, dynamic>{'is_everyone': true}
      : <String, dynamic>{'user_id': userId};
}

/// An attachment reference. v1 seeds carry none; the DTO stays minimal and the
/// signed URL is fetched on demand through the membership-checked endpoint.
class Attachment {
  const Attachment({required this.id, this.mime, this.name, this.bytes});

  final int id;
  final String? mime;
  final String? name;
  final int? bytes;

  factory Attachment.fromJson(Map<String, dynamic> json) => Attachment(
        id: asInt(json['id']),
        mime: json['mime'] as String?,
        name: json['name'] as String?,
        bytes: asIntOrNull(json['bytes']),
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        if (mime != null) 'mime': mime,
        if (name != null) 'name': name,
        if (bytes != null) 'bytes': bytes,
      };
}

class Message {
  const Message({
    required this.id,
    required this.sender,
    required this.body,
    this.kind = MessageKind.user,
    this.deleted = false,
    this.replyTo,
    this.mentions = const <Mention>[],
    this.attachments = const <Attachment>[],
    this.reactions = const <MessageReaction>[],
    this.editedAt,
    this.pinnedAt,
    this.createdAt,
    this.sendState = MessageSendState.sent,
    this.clientKey,
  });

  final int id;
  final MessageSender sender;
  final String body;
  final MessageKind kind;
  final bool deleted;
  final ReplyRef? replyTo;
  final List<Mention> mentions;
  final List<Attachment> attachments;
  final List<MessageReaction> reactions;
  final DateTime? editedAt;
  final DateTime? pinnedAt;
  final DateTime? createdAt;

  /// Local-only: the optimistic send lifecycle. Never comes off the wire.
  final MessageSendState sendState;

  /// Local-only: the Idempotency-Key of a pending/failed local bubble, used to
  /// reconcile against the server echo and to retry a failed send.
  final String? clientKey;

  bool get isSystem => kind == MessageKind.system;
  bool get isEdited => editedAt != null;
  bool get isPinned => pinnedAt != null;
  bool get isPending => sendState == MessageSendState.pending;
  bool get isFailed => sendState == MessageSendState.failed;

  /// Whether the 15-minute author edit window is still open (client hint only;
  /// the server is the authority and returns 409 when it has closed).
  bool editableAt(DateTime now) {
    final DateTime? created = createdAt;
    if (created == null) return false;
    return now.toUtc().difference(created.toUtc()) < const Duration(minutes: 15);
  }

  factory Message.fromJson(Map<String, dynamic> json) => Message(
        id: asInt(json['id']),
        sender: MessageSender.fromJson(asMap(json['sender'])),
        body: asString(json['body']),
        kind: _kindFrom(json['kind']),
        deleted: json['deleted'] == true,
        replyTo: json['reply_to'] is Map ? ReplyRef.fromJson(asMap(json['reply_to'])) : null,
        mentions: <Mention>[for (final Map<String, dynamic> m in asMapList(json['mentions'])) Mention.fromJson(m)],
        attachments: <Attachment>[
          for (final Map<String, dynamic> a in asMapList(json['attachments'])) Attachment.fromJson(a),
        ],
        reactions: <MessageReaction>[
          for (final Map<String, dynamic> r in asMapList(json['reactions'])) MessageReaction.fromJson(r),
        ],
        editedAt: asDateTime(json['edited_at']),
        pinnedAt: asDateTime(json['pinned_at']),
        createdAt: asDateTime(json['created_at']),
      );

  /// Serializes for the read-only offline cache (text set only, no media bytes).
  Map<String, dynamic> toCacheJson() => <String, dynamic>{
        'id': id,
        'sender': sender.toJson(),
        'body': body,
        'kind': kind == MessageKind.system ? 'system' : 'user',
        'deleted': deleted,
        if (replyTo != null) 'reply_to': replyTo!.toJson(),
        'mentions': <Map<String, dynamic>>[for (final Mention m in mentions) m.toJson()],
        'reactions': <Map<String, dynamic>>[for (final MessageReaction r in reactions) r.toJson()],
        'edited_at': editedAt?.toIso8601String(),
        'pinned_at': pinnedAt?.toIso8601String(),
        'created_at': createdAt?.toIso8601String(),
      };

  Message copyWith({
    int? id,
    String? body,
    bool? deleted,
    List<MessageReaction>? reactions,
    DateTime? editedAt,
    MessageSendState? sendState,
    String? clientKey,
  }) {
    return Message(
      id: id ?? this.id,
      sender: sender,
      body: body ?? this.body,
      kind: kind,
      deleted: deleted ?? this.deleted,
      replyTo: replyTo,
      mentions: mentions,
      attachments: attachments,
      reactions: reactions ?? this.reactions,
      editedAt: editedAt ?? this.editedAt,
      pinnedAt: pinnedAt,
      createdAt: createdAt,
      sendState: sendState ?? this.sendState,
      clientKey: clientKey ?? this.clientKey,
    );
  }

  /// Builds a local pending bubble for an optimistic send.
  factory Message.pending({
    required int localId,
    required MessageSender sender,
    required String body,
    required String clientKey,
    ReplyRef? replyTo,
    List<Mention> mentions = const <Mention>[],
    DateTime? createdAt,
  }) {
    return Message(
      id: localId,
      sender: sender,
      body: body,
      replyTo: replyTo,
      mentions: mentions,
      createdAt: createdAt ?? DateTime.now().toUtc(),
      sendState: MessageSendState.pending,
      clientKey: clientKey,
    );
  }
}
