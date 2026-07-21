// Ticket DTOs (ops.md 2 Tickets, 3). Hand-written tolerant client models
// matching the envelope `data` node. Residents see only their own tickets
// (ops.md TicketPolicy@viewOwn).
import '../../../api/models/json.dart';

class TicketSla {
  const TicketSla({this.respondBy, this.resolveBy, this.breached = false});

  final DateTime? respondBy;
  final DateTime? resolveBy;
  final bool breached;

  factory TicketSla.fromJson(Map<String, dynamic> json) => TicketSla(
        respondBy: asDateTime(json['respond_by']),
        resolveBy: asDateTime(json['resolve_by']),
        breached: asBool(json['breached']),
      );
}

class TicketComment {
  const TicketComment({
    required this.id,
    required this.body,
    this.authorName,
    this.createdAt,
  });

  final int id;
  final String body;
  final String? authorName;
  final DateTime? createdAt;

  factory TicketComment.fromJson(Map<String, dynamic> json) => TicketComment(
        id: asInt(json['id']),
        body: asString(json['body']),
        authorName: json['author_name'] as String? ?? (asMap(json['author'])['name'] as String?),
        createdAt: asDateTime(json['created_at']),
      );
}

class Ticket {
  const Ticket({
    required this.id,
    required this.status,
    required this.category,
    required this.priority,
    this.title,
    this.description,
    this.unitLabel,
    this.sla,
    this.photoUrls = const <String>[],
    this.comments = const <TicketComment>[],
    this.rating,
    this.createdAt,
  });

  final int id;

  /// open / in_progress / resolved / closed.
  final String status;
  final String category;
  final String priority;
  final String? title;
  final String? description;
  final String? unitLabel;
  final TicketSla? sla;
  final List<String> photoUrls;
  final List<TicketComment> comments;
  final int? rating;
  final DateTime? createdAt;

  bool get isClosed => status.toLowerCase() == 'closed';
  bool get isOpen => status.toLowerCase() == 'open' || status.toLowerCase() == 'in_progress';

  factory Ticket.fromJson(Map<String, dynamic> json) => Ticket(
        id: asInt(json['id']),
        status: asString(json['status'], fallback: 'open'),
        category: asString(json['category']),
        priority: asString(json['priority'], fallback: 'normal'),
        title: json['title'] as String?,
        description: json['description'] as String?,
        unitLabel: asMap(json['unit'])['label'] as String? ?? json['unit_label'] as String?,
        sla: json['sla'] is Map ? TicketSla.fromJson(asMap(json['sla'])) : null,
        photoUrls: <String>[
          for (final Object? p in (json['photos'] as List? ?? const <Object?>[]))
            if (p is Map && p['url'] is String) p['url'] as String
            else if (p is String) p,
        ],
        comments: <TicketComment>[
          for (final Map<String, dynamic> c in asMapList(json['comments'])) TicketComment.fromJson(c),
        ],
        rating: asIntOrNull(asMap(json['rating'])['stars']) ?? asIntOrNull(json['rating']),
        createdAt: asDateTime(json['created_at']),
      );
}

/// The fixed ticket categories the resident can pick (ops.md examples).
const List<String> ticketCategories = <String>[
  'plumbing',
  'electrical',
  'lift',
  'security',
  'cleaning',
  'general',
];

String ticketCategoryLabel(String c) => c.isEmpty ? 'General' : '${c[0].toUpperCase()}${c.substring(1)}';

const List<String> ticketPriorities = <String>['low', 'normal', 'high'];
