// Community DTOs (community.md 2, 3): announcements feed and polls with voting.
import '../../../api/models/json.dart';

class Announcement {
  const Announcement({
    required this.id,
    required this.title,
    this.body,
    this.authorName,
    this.postedAt,
  });

  final int id;
  final String title;
  final String? body;
  final String? authorName;
  final DateTime? postedAt;

  factory Announcement.fromJson(Map<String, dynamic> json) => Announcement(
        id: asInt(json['id']),
        title: asString(json['title']),
        body: json['body'] as String? ?? json['excerpt'] as String?,
        authorName: json['author_name'] as String? ?? asMap(json['author'])['name'] as String?,
        postedAt: asDateTime(json['posted_at'] ?? json['created_at']),
      );
}

class PollOption {
  const PollOption({required this.id, required this.label, this.votes = 0});

  final int id;
  final String label;
  final int votes;

  factory PollOption.fromJson(Map<String, dynamic> json) => PollOption(
        id: asInt(json['id']),
        label: asString(json['label']),
        votes: asInt(json['votes']),
      );
}

class Poll {
  const Poll({
    required this.id,
    required this.question,
    this.options = const <PollOption>[],
    this.mode = 'one_per_person',
    this.anonymous = false,
    this.hasVoted = false,
    this.certified = false,
    this.closesAt,
  });

  final int id;
  final String question;
  final List<PollOption> options;
  final String mode;
  final bool anonymous;
  final bool hasVoted;
  final bool certified;
  final DateTime? closesAt;

  int get totalVotes => options.fold<int>(0, (int s, PollOption o) => s + o.votes);
  bool get isClosed => closesAt != null && closesAt!.toUtc().isBefore(DateTime.now().toUtc());

  factory Poll.fromJson(Map<String, dynamic> json) => Poll(
        id: asInt(json['id']),
        question: asString(json['question']),
        options: <PollOption>[for (final Map<String, dynamic> m in asMapList(json['options'])) PollOption.fromJson(m)],
        mode: asString(json['mode'], fallback: 'one_per_person'),
        anonymous: asBool(json['anonymous']),
        hasVoted: asBool(json['has_voted']),
        certified: asBool(json['certified']),
        closesAt: asDateTime(json['closes_at']),
      );
}
