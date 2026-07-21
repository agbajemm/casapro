// Concierge DTOs (ai.md). Conversations, stored messages, coarse tool activity,
// and the AI status / degradation shape. Clients see only a tool NAME and a
// coarse STATUS (ai.md Section 4): never raw tool inputs or result payloads.
import '../../../api/models/json.dart';

/// The per-estate AI availability, branched on once (`GET /ai/status` and any
/// message response carry `data.status`).
enum AiAvailability {
  /// Fully enabled (tier full or budget_warning; chat behaves normally).
  enabled,

  /// No API key configured: render "Connect CasaPro Intelligence".
  disabled,

  /// Budget cap engaged for a non-interactive surface: a queued notice.
  deferred,

  /// Budget capped but interactive chat still runs on the fast tier.
  budgetCapped,

  /// Unrecognised: treated as disabled (fail safe to the designed state).
  unknown;

  bool get canChat => this == AiAvailability.enabled || this == AiAvailability.budgetCapped;
}

class AiStatus {
  const AiStatus({
    required this.availability,
    this.message,
    this.cta,
    this.notice,
    this.tier,
  });

  final AiAvailability availability;

  /// The human message for the disabled / deferred states.
  final String? message;

  /// The connect CTA label for the disabled state.
  final String? cta;

  /// A subtle degradation notice (budget_capped).
  final String? notice;

  /// The degradation tier string, when present (full / budget_capped / ...).
  final String? tier;

  factory AiStatus.fromJson(Map<String, dynamic> json) {
    final String status = asString(json['status'], fallback: 'unknown');
    final Map<String, dynamic> degradation = asMap(json['degradation']);
    final String tier = asString(degradation['tier']);
    final AiAvailability availability = switch (status) {
      'enabled' => tier == 'budget_capped' ? AiAvailability.budgetCapped : AiAvailability.enabled,
      'disabled' => AiAvailability.disabled,
      'deferred' => AiAvailability.deferred,
      _ => AiAvailability.unknown,
    };
    return AiStatus(
      availability: availability,
      message: json['message'] as String?,
      cta: json['cta'] as String?,
      notice: degradation['notice'] as String?,
      tier: tier.isEmpty ? null : tier,
    );
  }

  /// The disabled fallback used when a call fails safe.
  static const AiStatus disabledFallback = AiStatus(
    availability: AiAvailability.disabled,
    message: 'Connect CasaPro Intelligence to enable AI features.',
    cta: 'Connect CasaPro Intelligence',
  );
}

/// A conversation summary (`GET /ai/conversations`, `POST /ai/conversations`).
class AiConversation {
  const AiConversation({required this.id, required this.surface, this.status = 'active', this.createdAt});

  final int id;
  final String surface;
  final String status;
  final DateTime? createdAt;

  factory AiConversation.fromJson(Map<String, dynamic> json) => AiConversation(
        id: asInt(json['id']),
        surface: asString(json['surface'], fallback: 'concierge'),
        status: asString(json['status'], fallback: 'active'),
        createdAt: asDateTime(json['created_at']),
      );
}

/// The role of a chat message.
enum ChatRole { user, assistant }

/// Coarse tool activity as clients may see it (name + running/done/error).
class ToolActivity {
  const ToolActivity({required this.name, required this.status});

  final String name;

  /// running | done | error.
  final String status;

  bool get isDone => status == 'done';
  bool get isError => status == 'error';

  ToolActivity copyWith({String? status}) => ToolActivity(name: name, status: status ?? this.status);

  factory ToolActivity.fromJson(Map<String, dynamic> json) => ToolActivity(
        name: asString(json['name']),
        status: asString(json['status'], fallback: 'running'),
      );
}

/// A chat message (stored history or the live streaming turn). Untrusted model
/// text is only ever rendered as text, never evaluated (SECURITY.md 16).
class ChatMessage {
  const ChatMessage({
    required this.role,
    required this.text,
    this.id,
    this.tools = const <ToolActivity>[],
    this.deepLink,
    this.streaming = false,
    this.createdAt,
  });

  final ChatRole role;
  final String text;
  final String? id;
  final List<ToolActivity> tools;

  /// A terminal-`done` deep link (a route key or path) the client routes through
  /// the F1 router table; the concierge never moves money in-chat (ai.md).
  final String? deepLink;

  /// True while the assistant turn is still streaming.
  final bool streaming;
  final DateTime? createdAt;

  ChatMessage copyWith({
    String? text,
    String? id,
    List<ToolActivity>? tools,
    String? deepLink,
    bool? streaming,
  }) {
    return ChatMessage(
      role: role,
      text: text ?? this.text,
      id: id ?? this.id,
      tools: tools ?? this.tools,
      deepLink: deepLink ?? this.deepLink,
      streaming: streaming ?? this.streaming,
      createdAt: createdAt,
    );
  }

  factory ChatMessage.fromJson(Map<String, dynamic> json) {
    final Object? tools = json['tools'];
    return ChatMessage(
      role: asString(json['role']) == 'user' ? ChatRole.user : ChatRole.assistant,
      text: asString(json['text']),
      id: json['id'] as String?,
      tools: tools is List
          ? <ToolActivity>[for (final Object? t in tools) ToolActivity.fromJson(asMap(t))]
          : const <ToolActivity>[],
      createdAt: asDateTime(json['created_at']),
    );
  }
}
