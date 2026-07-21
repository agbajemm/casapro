// Small result wrappers for mutations that carry meta the UI must react to.
import 'message.dart';

/// The result of a send: the confirmed message plus the reconciliation meta.
/// [droppedMentions] lists user ids the server refused (not current co-members),
/// surfaced to the sender per the messaging.md mention-parsing contract.
/// [idempotentReplay] is true when this was a 24h replay of a prior send.
class SendResult {
  const SendResult({
    required this.message,
    this.droppedMentions = const <int>[],
    this.idempotentReplay = false,
  });

  final Message message;
  final List<int> droppedMentions;
  final bool idempotentReplay;
}

/// The catch-up summary result. When AI is disabled the server returns HTTP 200
/// with [aiDisabled] true and a human [message] (never an error envelope).
class CatchUpResult {
  const CatchUpResult({required this.aiDisabled, required this.message, this.summary});

  final bool aiDisabled;
  final String message;

  /// The generated summary text when AI is available.
  final String? summary;

  factory CatchUpResult.fromJson(Map<String, dynamic> json) {
    final String status = (json['status'] ?? '').toString();
    if (status == 'ai_disabled') {
      return CatchUpResult(
        aiDisabled: true,
        message: (json['message'] ?? 'Catch me up is unavailable right now.').toString(),
      );
    }
    return CatchUpResult(
      aiDisabled: false,
      message: (json['message'] ?? '').toString(),
      summary: (json['summary'] ?? json['message'])?.toString(),
    );
  }
}

/// Per-channel notification preferences (the tenant-scoped channel sub-resource).
class ChannelPrefs {
  const ChannelPrefs({required this.newMessages, this.mutedUntil});

  final String newMessages;
  final DateTime? mutedUntil;
}
