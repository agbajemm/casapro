// Channel DTOs (messaging.md Section 3). Verified against the live seeded API:
// list rows carry {id,type,name,official,unread,last_message_at,muted_until};
// the detail adds {slow_mode_seconds,building_id,my_membership,settings}.
import '../../../api/models/json.dart';

/// Channel type. `estate` is the single default General channel, `building`
/// tracks a tower/block, `group` is an interest group.
enum ChannelType {
  estate,
  building,
  group;

  static ChannelType fromWire(Object? value) {
    switch (asString(value)) {
      case 'estate':
        return ChannelType.estate;
      case 'building':
        return ChannelType.building;
      default:
        return ChannelType.group;
    }
  }
}

/// A member's role in a channel. `channelAdmin` unlocks @everyone, pin, moderate.
enum ChannelRole {
  member,
  channelAdmin;

  static ChannelRole fromWire(Object? value) =>
      asString(value) == 'channel_admin' ? ChannelRole.channelAdmin : ChannelRole.member;

  bool get isAdmin => this == ChannelRole.channelAdmin;
}

/// The caller's membership row on the channel detail (role + preferences).
class MyMembership {
  const MyMembership({
    this.role = ChannelRole.member,
    this.notifyLevel = 'digest_hourly',
    this.mutedUntil,
    this.lastReadMessageId,
  });

  final ChannelRole role;
  final String notifyLevel;
  final DateTime? mutedUntil;
  final int? lastReadMessageId;

  factory MyMembership.fromJson(Map<String, dynamic> json) => MyMembership(
        role: ChannelRole.fromWire(json['role']),
        notifyLevel: asString(json['notify_level'], fallback: 'digest_hourly'),
        mutedUntil: asDateTime(json['muted_until']),
        lastReadMessageId: asIntOrNull(json['last_read_message_id']),
      );
}

class Channel {
  const Channel({
    required this.id,
    required this.type,
    required this.name,
    this.official = false,
    this.unread = 0,
    this.lastMessageAt,
    this.mutedUntil,
    this.slowModeSeconds = 0,
    this.buildingId,
    this.myMembership,
  });

  final int id;
  final ChannelType type;
  final String name;

  /// Estate/manager channels: rendered with the gold official marker (SYNTHESIS
  /// 2.4).
  final bool official;
  final int unread;
  final DateTime? lastMessageAt;

  /// When set and in the future, the channel is muted until this instant.
  final DateTime? mutedUntil;
  final int slowModeSeconds;
  final int? buildingId;

  /// Present on the detail response only.
  final MyMembership? myMembership;

  bool isMutedAt(DateTime now) {
    final DateTime? until = mutedUntil;
    return until != null && until.toUtc().isAfter(now.toUtc());
  }

  bool get amChannelAdmin => myMembership?.role.isAdmin ?? false;

  factory Channel.fromJson(Map<String, dynamic> json) => Channel(
        id: asInt(json['id']),
        type: ChannelType.fromWire(json['type']),
        name: asString(json['name']),
        official: json['official'] == true,
        unread: asInt(json['unread']),
        lastMessageAt: asDateTime(json['last_message_at']),
        mutedUntil: asDateTime(json['muted_until']),
        slowModeSeconds: asInt(json['slow_mode_seconds']),
        buildingId: asIntOrNull(json['building_id']),
        myMembership:
            json['my_membership'] is Map ? MyMembership.fromJson(asMap(json['my_membership'])) : null,
      );

  Channel copyWith({int? unread, DateTime? mutedUntil, bool clearMute = false}) => Channel(
        id: id,
        type: type,
        name: name,
        official: official,
        unread: unread ?? this.unread,
        lastMessageAt: lastMessageAt,
        mutedUntil: clearMute ? null : (mutedUntil ?? this.mutedUntil),
        slowModeSeconds: slowModeSeconds,
        buildingId: buildingId,
        myMembership: myMembership,
      );
}

/// A co-member returned by the mention autocomplete (`?search=`), scoped to the
/// channel only, never the estate directory (enumeration guard).
class ChannelMember {
  const ChannelMember({required this.userId, required this.name, this.unit, this.role = 'member'});

  final int userId;
  final String name;
  final String? unit;
  final String role;

  factory ChannelMember.fromJson(Map<String, dynamic> json) => ChannelMember(
        userId: asInt(json['user_id']),
        name: asString(json['name']),
        unit: json['unit'] as String?,
        role: asString(json['role'], fallback: 'member'),
      );
}

/// Mute durations offered from the header (messaging.md: 8h | 1w | forever | off).
enum MuteDuration {
  eightHours('8h', 'Mute for 8 hours'),
  oneWeek('1w', 'Mute for 1 week'),
  forever('forever', 'Mute forever'),
  off('off', 'Unmute');

  const MuteDuration(this.wire, this.label);

  final String wire;
  final String label;
}

/// Per-channel new-message notification level (messaging.md channel scopes).
enum ChannelNotifyLevel {
  immediate('immediate', 'Every message'),
  digestHourly('digest_hourly', 'Hourly digest'),
  digestDaily('digest_daily', 'Daily digest'),
  off('off', 'Off');

  const ChannelNotifyLevel(this.wire, this.label);

  final String wire;
  final String label;

  static ChannelNotifyLevel fromWire(String? wire) {
    for (final ChannelNotifyLevel l in ChannelNotifyLevel.values) {
      if (l.wire == wire) return l;
    }
    return ChannelNotifyLevel.digestHourly;
  }
}
