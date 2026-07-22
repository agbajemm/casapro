// Android notification channels and iOS thread ids, one per Addendum B category
// (B4). Importance tracks the B4 map: Access urgent, Announcements immediate
// (both high), Money / Operations / Stay / Community default (quiet hours are
// held server-side, not by muting the channel). Created at first run by the
// PushProvider so a delivered push lands in the right lane with the right heads-up
// behavior. iOS uses the same category string as the APNs thread id (push.md).
import 'push_message.dart';

/// The two Android importance levels the category map needs. `high` shows a
/// heads-up banner (urgent / immediate); `standard` posts quietly to the tray.
enum PushImportance { high, standard }

/// One Android channel / iOS thread definition.
class PushChannelSpec {
  const PushChannelSpec({
    required this.category,
    required this.name,
    required this.description,
    required this.importance,
  });

  final PushCategory category;
  final String name;
  final String description;
  final PushImportance importance;

  /// Android channel id and iOS thread id are both the category wire string, so
  /// web, email, push and the registry all speak one vocabulary (push.md).
  String get id => category.wire;
}

/// The canonical channel set, created at first run. Copy is redaction-safe and
/// carries no em dashes.
const List<PushChannelSpec> casaPushChannels = <PushChannelSpec>[
  PushChannelSpec(
    category: PushCategory.access,
    name: 'Access and gate',
    description: 'A guest at the gate, a code used, a delivery for you.',
    importance: PushImportance.high,
  ),
  PushChannelSpec(
    category: PushCategory.money,
    name: 'Payments',
    description: 'Receipts, invoices, and refund outcomes.',
    importance: PushImportance.standard,
  ),
  PushChannelSpec(
    category: PushCategory.community,
    name: 'Community',
    description: 'Mentions, replies, and channel messages.',
    importance: PushImportance.standard,
  ),
  PushChannelSpec(
    category: PushCategory.operations,
    name: 'Operations',
    description: 'Ticket updates, amenity reminders, and WiFi rotations.',
    importance: PushImportance.standard,
  ),
  PushChannelSpec(
    category: PushCategory.stay,
    name: 'Your stay',
    description: 'Booking, welcome pack, checkout, and deposit updates.',
    importance: PushImportance.standard,
  ),
  PushChannelSpec(
    category: PushCategory.announcements,
    name: 'Announcements',
    description: 'Estate broadcasts from your management.',
    importance: PushImportance.high,
  ),
];
