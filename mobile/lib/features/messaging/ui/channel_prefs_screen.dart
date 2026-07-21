// ChannelPrefsScreen: per-channel new-message notification levels, quiet by
// default (SYNTHESIS 2.5). The copy states the philosophy plainly: mentions and
// replies always reach you; ordinary chatter is digested. Mute lives on each
// channel header; this screen owns the digest level.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../models/channel.dart';
import '../state/channel_list_controller.dart';
import '../state/channel_prefs_controller.dart';

class ChannelPrefsScreen extends ConsumerStatefulWidget {
  const ChannelPrefsScreen({super.key});

  @override
  ConsumerState<ChannelPrefsScreen> createState() => _ChannelPrefsScreenState();
}

class _ChannelPrefsScreenState extends ConsumerState<ChannelPrefsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(channelPrefsControllerProvider.notifier).load();
      ref.read(channelListControllerProvider.notifier).load(initial: true);
    });
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final ChannelPrefsState prefs = ref.watch(channelPrefsControllerProvider);
    final ChannelListState list = ref.watch(channelListControllerProvider);

    return Scaffold(
      appBar: AppBar(backgroundColor: Colors.transparent, title: const Text('Notifications')),
      extendBodyBehindAppBar: true,
      body: AmbientField(
        child: SafeArea(
          child: ListView(
            padding: const EdgeInsets.all(CasaSpace.lg),
            children: <Widget>[
              GlassPanel(
                tier: GlassTier.tier1,
                child: Row(
                  children: <Widget>[
                    const Icon(Icons.notifications_active_outlined, color: CasaPalette.goldSoft),
                    const SizedBox(width: CasaSpace.md),
                    Expanded(
                      child: Text(
                        'Quiet by default. Mentions and replies always reach you right away. Everyday chatter is gathered into a digest so it never crowds you.',
                        style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: CasaSpace.lg),
              if (prefs.loading || list.loading)
                const Column(
                  children: <Widget>[
                    Skeleton(height: 72, radius: 16),
                    SizedBox(height: CasaSpace.md),
                    Skeleton(height: 72, radius: 16),
                  ],
                )
              else
                for (final Channel c in list.channels) ...<Widget>[
                  _PrefRow(
                    channel: c,
                    level: prefs.levels[c.id] ?? ChannelNotifyLevel.digestHourly,
                    onChange: (ChannelNotifyLevel level) =>
                        ref.read(channelPrefsControllerProvider.notifier).setLevel(c.id, level),
                  ),
                  const SizedBox(height: CasaSpace.md),
                ],
            ],
          ),
        ),
      ),
    );
  }
}

class _PrefRow extends StatelessWidget {
  const _PrefRow({required this.channel, required this.level, required this.onChange});

  final Channel channel;
  final ChannelNotifyLevel level;
  final void Function(ChannelNotifyLevel) onChange;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Flexible(
                child: Text(
                  channel.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: CasaFonts.sans,
                    fontSize: CasaTextSizes.bodySmall,
                    fontWeight: FontWeight.w700,
                    color: colors.textPrimary,
                  ),
                ),
              ),
              if (channel.official) ...<Widget>[
                const SizedBox(width: 6),
                const Icon(Icons.verified, size: 15, color: CasaPalette.gold),
              ],
            ],
          ),
          const SizedBox(height: CasaSpace.sm),
          Wrap(
            spacing: CasaSpace.sm,
            runSpacing: CasaSpace.sm,
            children: <Widget>[
              for (final ChannelNotifyLevel l in ChannelNotifyLevel.values)
                _LevelChip(label: l.label, selected: l == level, onTap: () => onChange(l)),
            ],
          ),
        ],
      ),
    );
  }
}

class _LevelChip extends StatelessWidget {
  const _LevelChip({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        decoration: BoxDecoration(
          color: selected ? CasaPalette.gold.withValues(alpha: 0.16) : colors.fill1,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: selected ? CasaPalette.gold.withValues(alpha: 0.55) : colors.hairline,
            width: 1,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontFamily: CasaFonts.sans,
            fontSize: CasaTextSizes.caption,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
            color: selected ? CasaPalette.goldSoft : colors.textSecondary,
          ),
        ),
      ),
    );
  }
}
