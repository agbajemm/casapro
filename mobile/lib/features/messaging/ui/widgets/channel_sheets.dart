// Small bottom sheets and inline cards for the chat surface: the one-tap mute
// menu (8h / 1 week / forever / off), the catch-up card surfaced on big unread
// counts, and the offline staleness banner. All copy is plain and warm.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';
import '../../models/channel.dart';
import 'time_format.dart';

/// Opens the mute menu and returns the chosen duration, or null if dismissed.
Future<MuteDuration?> showMuteSheet(BuildContext context, {required bool currentlyMuted}) {
  final CasaColors colors = CasaTheme.of(context).colors;
  return showModalBottomSheet<MuteDuration>(
    context: context,
    backgroundColor: Colors.transparent,
    builder: (BuildContext context) {
      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(CasaSpace.lg),
          child: GlassPanel(
            tier: GlassTier.tier3,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Text(
                  currentlyMuted ? 'This channel is muted' : 'Mute notifications',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: CasaSpace.md),
                for (final MuteDuration d in <MuteDuration>[
                  MuteDuration.eightHours,
                  MuteDuration.oneWeek,
                  MuteDuration.forever,
                ])
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: Icon(Icons.notifications_off_outlined, color: colors.textSecondary),
                    title: Text(d.label, style: TextStyle(color: colors.textPrimary)),
                    onTap: () => Navigator.of(context).pop(d),
                  ),
                if (currentlyMuted)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.notifications_active_outlined, color: CasaPalette.jade),
                    title: const Text('Unmute', style: TextStyle(color: CasaPalette.jade)),
                    onTap: () => Navigator.of(context).pop(MuteDuration.off),
                  ),
              ],
            ),
          ),
        ),
      );
    },
  );
}

/// The "Catch me up" prompt, surfaced on a big unread count. Tapping it runs the
/// AI summary; the ai_disabled state is a designed prompt, handled by the caller.
class CatchUpCard extends StatelessWidget {
  const CatchUpCard({required this.unread, required this.onTap, super.key});

  final int unread;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, 0),
      child: GlassPanel(
        tier: GlassTier.tier1,
        onTap: onTap,
        child: Row(
          children: <Widget>[
            const Icon(Icons.auto_awesome, color: CasaPalette.goldSoft, size: 20),
            const SizedBox(width: CasaSpace.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  Text('Catch me up', style: Theme.of(context).textTheme.titleMedium),
                  Text(
                    'Summarize the $unread messages you missed',
                    style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                  ),
                ],
              ),
            ),
            Icon(Icons.chevron_right, color: colors.textSecondary),
          ],
        ),
      ),
    );
  }
}

/// The honest offline stamp: a read-only cache is never silently stale.
class StalenessBanner extends StatelessWidget {
  const StalenessBanner({required this.cachedAt, this.offline = true, super.key});

  final DateTime cachedAt;
  final bool offline;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: CasaPalette.amber.withValues(alpha: 0.16),
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.lg, vertical: CasaSpace.sm),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: <Widget>[
          const Icon(Icons.cloud_off, size: 14, color: CasaPalette.amber),
          const SizedBox(width: CasaSpace.sm),
          Flexible(
            child: Text(
              offline
                  ? 'Offline. Showing saved messages. ${syncedStamp(cachedAt)}'
                  : syncedStamp(cachedAt),
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: CasaTextSizes.caption, color: CasaPalette.amber),
            ),
          ),
        ],
      ),
    );
  }
}
