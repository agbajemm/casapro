// Delivery DTOs (docs/api/deliveries.md, frozen contract). B10 owns the server
// model; F6 hand-writes tolerant client DTOs (no build_runner) matching the
// envelope `data` node. The map form round-trips through the read-only offline
// delivery cache (state only, never the access-code plaintext: that is a
// credential and is stripped before it touches disk, SECURITY.md F-mobile 11/12).
import '../../../api/models/json.dart';

/// The delivery lifecycle status (deliveries.md Section 1):
/// `expected -> arrived -> in_custody -> out_for_handover -> collected`.
enum DeliveryStatus { expected, arrived, inCustody, outForHandover, collected, unknown }

DeliveryStatus deliveryStatusFrom(String raw) {
  switch (raw) {
    case 'expected':
      return DeliveryStatus.expected;
    case 'arrived':
      return DeliveryStatus.arrived;
    case 'in_custody':
      return DeliveryStatus.inCustody;
    case 'out_for_handover':
      return DeliveryStatus.outForHandover;
    case 'collected':
      return DeliveryStatus.collected;
    default:
      return DeliveryStatus.unknown;
  }
}

String deliveryStatusWire(DeliveryStatus s) {
  switch (s) {
    case DeliveryStatus.expected:
      return 'expected';
    case DeliveryStatus.arrived:
      return 'arrived';
    case DeliveryStatus.inCustody:
      return 'in_custody';
    case DeliveryStatus.outForHandover:
      return 'out_for_handover';
    case DeliveryStatus.collected:
      return 'collected';
    case DeliveryStatus.unknown:
      return 'expected';
  }
}

/// A short human label for a status.
String deliveryStatusLabel(DeliveryStatus s) {
  switch (s) {
    case DeliveryStatus.expected:
      return 'Expected';
    case DeliveryStatus.arrived:
      return 'Arrived at gate';
    case DeliveryStatus.inCustody:
      return 'In custody';
    case DeliveryStatus.outForHandover:
      return 'Out for handover';
    case DeliveryStatus.collected:
      return 'Collected';
    case DeliveryStatus.unknown:
      return 'Delivery';
  }
}

/// The four collapsed tracker stages the timeline renders (mirrors the web
/// DeliveryStatusTracker: `out_for_handover` shares the custody stage).
enum TrackerStage { expected, arrived, custody, collected }

const List<TrackerStage> kTrackerOrder = <TrackerStage>[
  TrackerStage.expected,
  TrackerStage.arrived,
  TrackerStage.custody,
  TrackerStage.collected,
];

String trackerStageLabel(TrackerStage s) {
  switch (s) {
    case TrackerStage.expected:
      return 'Expected';
    case TrackerStage.arrived:
      return 'Arrived at gate';
    case TrackerStage.custody:
      return 'In custody';
    case TrackerStage.collected:
      return 'Collected';
  }
}

/// Maps the five wire statuses onto the four tracker stages.
TrackerStage trackerStageOf(DeliveryStatus s) {
  switch (s) {
    case DeliveryStatus.expected:
    case DeliveryStatus.unknown:
      return TrackerStage.expected;
    case DeliveryStatus.arrived:
      return TrackerStage.arrived;
    case DeliveryStatus.inCustody:
    case DeliveryStatus.outForHandover:
      return TrackerStage.custody;
    case DeliveryStatus.collected:
      return TrackerStage.collected;
  }
}

/// The resident's standing drop preference on an expected delivery (3.1).
enum DropPreference { leaveAtGate, callMe, handToStaff }

DropPreference dropPreferenceFrom(String raw) {
  switch (raw) {
    case 'leave_at_gate':
      return DropPreference.leaveAtGate;
    case 'hand_to_staff':
      return DropPreference.handToStaff;
    case 'call_me':
    default:
      return DropPreference.callMe;
  }
}

String dropPreferenceWire(DropPreference p) {
  switch (p) {
    case DropPreference.leaveAtGate:
      return 'leave_at_gate';
    case DropPreference.callMe:
      return 'call_me';
    case DropPreference.handToStaff:
      return 'hand_to_staff';
  }
}

String dropPreferenceLabel(DropPreference p) {
  switch (p) {
    case DropPreference.leaveAtGate:
      return 'Leave at gate';
    case DropPreference.callMe:
      return 'Call me';
    case DropPreference.handToStaff:
      return 'Hand to household member';
  }
}

/// The resident's live arrival action (3.2). `let_up` and `hold_at_gate` need no
/// occupant; `hand_to_staff` carries a validated `named_occupancy_id`.
enum ReleaseResolution { letUp, holdAtGate, handToStaff }

String releaseResolutionWire(ReleaseResolution r) {
  switch (r) {
    case ReleaseResolution.letUp:
      return 'let_up';
    case ReleaseResolution.holdAtGate:
      return 'hold_at_gate';
    case ReleaseResolution.handToStaff:
      return 'hand_to_staff';
  }
}

/// The expected delivery window.
class DeliveryWindow {
  const DeliveryWindow({this.from, this.to});

  final DateTime? from;
  final DateTime? to;

  factory DeliveryWindow.fromJson(Map<String, dynamic> json) => DeliveryWindow(
        from: asDateTime(json['from'] ?? json['starts_at']),
        to: asDateTime(json['to'] ?? json['ends_at']),
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'from': from?.toIso8601String(),
        'to': to?.toIso8601String(),
      };
}

/// The minted `purpose: delivery` access code the resident forwards to the
/// courier. The `code` and `qr_token` are credentials: held only in the live
/// session and never written to the offline cache (see [Delivery.toCacheJson]).
class DeliveryCode {
  const DeliveryCode({required this.id, required this.code, this.qrToken, this.window, this.maxUses});

  final int id;
  final String code;
  final String? qrToken;
  final DeliveryWindow? window;
  final int? maxUses;

  factory DeliveryCode.fromJson(Map<String, dynamic> json) => DeliveryCode(
        id: asInt(json['id']),
        code: asString(json['code']),
        qrToken: json['qr_token'] as String?,
        maxUses: asIntOrNull(json['max_uses']),
        window: json['window'] is Map ? DeliveryWindow.fromJson(asMap(json['window'])) : null,
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        'code': code,
        'qr_token': qrToken,
        'max_uses': maxUses,
        'window': window?.toJson(),
      };
}

/// A single immutable custody-trail event (deliveries.md, delivery_events). Feeds
/// the tracker timestamps/actors and the dispute custody trail.
class DeliveryEvent {
  const DeliveryEvent({required this.type, this.actorName, this.at, this.note});

  final String type;
  final String? actorName;
  final DateTime? at;
  final String? note;

  /// The tracker stage this event maps to, when its type names a status.
  TrackerStage? get stage {
    final DeliveryStatus s = deliveryStatusFrom(type.replaceFirst('delivery.', ''));
    if (s == DeliveryStatus.unknown) return null;
    return trackerStageOf(s);
  }

  factory DeliveryEvent.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> actor = asMap(json['actor']);
    final Map<String, dynamic> meta = asMap(json['meta']);
    return DeliveryEvent(
      type: asString(json['type']),
      actorName: (actor['name'] as String?) ?? (json['actor_name'] as String?),
      at: asDateTime(json['created_at'] ?? json['at']),
      note: (meta['note'] as String?) ?? (json['note'] as String?),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'type': type,
        'actor_name': actorName,
        'created_at': at?.toIso8601String(),
        'note': note,
      };
}

/// Proof of collection shown when a delivery closes (deliveries.md 3.4): who
/// received it (badge-verified) and an optional parcel photo.
class CollectionProof {
  const CollectionProof({this.receivedByName, this.occupancyId, this.badgeVerified = false, this.photoUrl});

  final String? receivedByName;
  final int? occupancyId;
  final bool badgeVerified;
  final String? photoUrl;

  bool get isEmpty => receivedByName == null && photoUrl == null;

  factory CollectionProof.fromJson(Map<String, dynamic> json) => CollectionProof(
        receivedByName: json['name'] as String?,
        occupancyId: asIntOrNull(json['occupancy_id']),
        badgeVerified: asBool(json['badge_verified']),
        photoUrl: null,
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'name': receivedByName,
        'occupancy_id': occupancyId,
        'badge_verified': badgeVerified,
      };
}

/// A resident delivery (deliveries.md 3.1). Tolerant of the create response, the
/// list rows and the single-delivery detail (which adds the events trail).
class Delivery {
  const Delivery({
    required this.id,
    required this.status,
    required this.kind,
    this.vendor,
    this.description,
    this.dropPreference = DropPreference.callMe,
    this.perishable = false,
    this.unitId,
    this.unitLabel,
    this.code,
    this.expectedWindow,
    this.custodyLocation,
    this.courierPhone,
    this.arrivedAt,
    this.collectedAt,
    this.createdAt,
    this.events = const <DeliveryEvent>[],
    this.proof,
    this.proofPhotoUrl,
  });

  final int id;
  final DeliveryStatus status;

  /// `expected` or `walkup`.
  final String kind;
  final String? vendor;
  final String? description;
  final DropPreference dropPreference;
  final bool perishable;
  final int? unitId;
  final String? unitLabel;

  /// The minted delivery code (credential, live-session only, never cached).
  final DeliveryCode? code;
  final DeliveryWindow? expectedWindow;
  final String? custodyLocation;
  final String? courierPhone;
  final DateTime? arrivedAt;
  final DateTime? collectedAt;
  final DateTime? createdAt;
  final List<DeliveryEvent> events;
  final CollectionProof? proof;
  final String? proofPhotoUrl;

  bool get isCollected => status == DeliveryStatus.collected;
  bool get isWalkUp => kind == 'walkup';

  /// Whether the resident can still act on arrival (let up / hold / release).
  bool get canAct =>
      status == DeliveryStatus.arrived ||
      status == DeliveryStatus.inCustody ||
      status == DeliveryStatus.outForHandover;

  TrackerStage get stage => trackerStageOf(status);

  factory Delivery.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> unit = asMap(json['unit']);
    final Map<String, dynamic> received = asMap(json['received_by']);
    return Delivery(
      id: asInt(json['id']),
      status: deliveryStatusFrom(asString(json['status'], fallback: 'expected')),
      kind: asString(json['kind'], fallback: 'expected'),
      vendor: json['vendor'] as String?,
      description: json['description'] as String?,
      dropPreference: dropPreferenceFrom(asString(json['drop_preference'], fallback: 'call_me')),
      perishable: asBool(json['perishable']),
      unitId: asIntOrNull(json['unit_id']) ?? asIntOrNull(unit['id']),
      unitLabel: unit['label'] as String?,
      code: json['access_code'] is Map ? DeliveryCode.fromJson(asMap(json['access_code'])) : null,
      expectedWindow:
          json['expected_window'] is Map ? DeliveryWindow.fromJson(asMap(json['expected_window'])) : null,
      custodyLocation: json['custody_location'] as String?,
      courierPhone: json['courier_phone'] as String?,
      arrivedAt: asDateTime(json['arrived_at']),
      collectedAt: asDateTime(json['collected_at']),
      createdAt: asDateTime(json['created_at']),
      events: <DeliveryEvent>[
        for (final Map<String, dynamic> e in asMapList(json['delivery_events'] ?? json['events']))
          DeliveryEvent.fromJson(e),
      ],
      proof: received.isEmpty ? null : CollectionProof.fromJson(received),
      proofPhotoUrl: json['proof_photo_url'] as String?,
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        'status': deliveryStatusWire(status),
        'kind': kind,
        'vendor': vendor,
        'description': description,
        'drop_preference': dropPreferenceWire(dropPreference),
        'perishable': perishable,
        'unit_id': unitId,
        'unit': <String, dynamic>{'id': unitId, 'label': unitLabel},
        'access_code': code?.toJson(),
        'expected_window': expectedWindow?.toJson(),
        'custody_location': custodyLocation,
        'courier_phone': courierPhone,
        'arrived_at': arrivedAt?.toIso8601String(),
        'collected_at': collectedAt?.toIso8601String(),
        'created_at': createdAt?.toIso8601String(),
        'delivery_events': <Map<String, dynamic>>[for (final DeliveryEvent e in events) e.toJson()],
        'received_by': proof?.toJson(),
        'proof_photo_url': proofPhotoUrl,
      };

  /// The disk form for the read-only offline cache: identical to [toJson] but
  /// with the credential fields (`access_code.code`/`qr_token`, `courier_phone`
  /// PII) stripped, so no secret or PII is ever persisted to the plain box.
  Map<String, dynamic> toCacheJson() {
    final Map<String, dynamic> map = toJson();
    map['access_code'] = null;
    map['courier_phone'] = null;
    map['proof_photo_url'] = null;
    return map;
  }
}
