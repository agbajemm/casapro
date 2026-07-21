// ChannelListScreen: my channels with unread badges and a gold official marker
// on estate/manager channels (SYNTHESIS 2.4). Channel separation is visible; a
// one-tap mute is available from each row. Honest loading / empty / error /
// offline states with a last-synced stamp.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../design/design.dart';
import '../messaging_routes.dart';
import '../models/channel.dart';
import '../state/channel_list_controller.dart';
import 'widgets/channel_sheets.dart';
import 'widgets/time_format.dart';

class ChannelListScreen extends ConsumerStatefulWidget {
  const ChannelListScreen({super.key});

  @override
  ConsumerState<ChannelListScreen> createState() => _ChannelListScreenState();
}

class _ChannelListScreenState extends ConsumerState<ChannelListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(channelListControllerProvider.notifier).start();
    });
  }

  @override
  void dispose() {
    ref.read(channelListControllerProvider.notifier).stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final ChannelListState state = ref.watch(channelListControllerProvider);

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        title: const Text('Community'),
        actions: <Widget>[
          IconButton(
            icon: Icon(Icons.tune, color: colors.textPrimary),
            tooltip: 'Notification preferences',
            onPressed: () => context.push('${MessagingRoutes.list}/preferences'),
          ),
        ],
      ),
      extendBodyBehindAppBar: true,
      body: AmbientField(
        child: SafeArea(
          child: RefreshIndicator(
            onRefresh: () => ref.read(channelListControllerProvider.notifier).load(initial: true),
            child: _body(context, state, colors),
          ),
        ),
      ),
    );
  }

  Widget _body(BuildContext context, ChannelListState state, CasaColors colors) {
    if (state.loading && state.channels.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: const <Widget>[
          Skeleton(height: 72, radius: 16),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 72, radius: 16),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 72, radius: 16),
        ],
      );
    }

    if (state.isOfflineWithNothing) {
      return _centered(
        icon: Icons.wifi_off,
        title: 'You are offline',
        subtitle: 'Your channels will appear as soon as you reconnect.',
        colors: colors,
      );
    }

    if (state.error != null && state.channels.isEmpty) {
      return _centered(
        icon: Icons.error_outline,
        title: 'We could not load your channels',
        subtitle: 'Pull down to try again.',
        colors: colors,
      );
    }

    if (state.isEmpty) {
      return _centered(
        icon: Icons.forum_outlined,
        title: 'No channels yet',
        subtitle: 'When you are added to a community channel, it will show up here.',
        colors: colors,
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(CasaSpace.lg),
      itemCount: state.channels.length + 1,
      separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
      itemBuilder: (BuildContext context, int index) {
        if (index == state.channels.length) {
          return state.lastSyncedAt == null
              ? const SizedBox.shrink()
              : Padding(
                  padding: const EdgeInsets.only(top: CasaSpace.sm),
                  child: Center(
                    child: Text(
                      syncedStamp(state.lastSyncedAt!.toUtc()),
                      style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                    ),
                  ),
                );
        }
        return _ChannelRow(
          channel: state.channels[index],
          onOpen: () => context.push(MessagingRoutes.channel(state.channels[index].id)),
          onMute: () => _mute(context, state.channels[index]),
        );
      },
    );
  }

  Future<void> _mute(BuildContext context, Channel channel) async {
    final MuteDuration? choice =
        await showMuteSheet(context, currentlyMuted: channel.isMutedAt(DateTime.now()));
    if (choice == null) return;
    await ref.read(channelListControllerProvider.notifier).mute(channel.id, choice);
  }

  Widget _centered({
    required IconData icon,
    required String title,
    required String subtitle,
    required CasaColors colors,
  }) {
    return ListView(
      children: <Widget>[
        SizedBox(height: MediaQuery.of(context).size.height * 0.22),
        Icon(icon, size: 40, color: colors.textSecondary),
        const SizedBox(height: CasaSpace.md),
        Center(child: Text(title, style: Theme.of(context).textTheme.titleLarge)),
        const SizedBox(height: CasaSpace.xs),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: CasaSpace.xxl),
          child: Text(
            subtitle,
            textAlign: TextAlign.center,
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
        ),
      ],
    );
  }
}

class _ChannelRow extends StatelessWidget {
  const _ChannelRow({required this.channel, required this.onOpen, required this.onMute});

  final Channel channel;
  final VoidCallback onOpen;
  final VoidCallback onMute;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool muted = channel.isMutedAt(DateTime.now());
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onOpen,
      child: Row(
        children: <Widget>[
          _Avatar(channel: channel, colors: colors),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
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
                    if (muted) ...<Widget>[
                      const SizedBox(width: 6),
                      Icon(Icons.notifications_off, size: 14, color: colors.textSecondary),
                    ],
                  ],
                ),
                const SizedBox(height: 2),
                Text(
                  channel.lastMessageAt == null
                      ? 'No messages yet'
                      : 'Active ${formatRelative(channel.lastMessageAt!.toUtc())}',
                  style: TextStyle(fontSize: CasaTextSizes.caption, color: colors.textSecondary),
                ),
              ],
            ),
          ),
          const SizedBox(width: CasaSpace.sm),
          if (channel.unread > 0) _UnreadBadge(count: channel.unread),
          IconButton(
            icon: Icon(
              muted ? Icons.notifications_off_outlined : Icons.notifications_none,
              color: colors.textSecondary,
              size: 20,
            ),
            tooltip: muted ? 'Muted' : 'Mute',
            onPressed: onMute,
          ),
        ],
      ),
    );
  }
}

class _Avatar extends StatelessWidget {
  const _Avatar({required this.channel, required this.colors});

  final Channel channel;
  final CasaColors colors;

  @override
  Widget build(BuildContext context) {
    final IconData icon = switch (channel.type) {
      ChannelType.estate => Icons.apartment,
      ChannelType.building => Icons.holiday_village_outlined,
      ChannelType.group => Icons.groups_outlined,
    };
    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        color: channel.official ? CasaPalette.gold.withValues(alpha: 0.14) : colors.fill2,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colors.hairline, width: 1),
      ),
      child: Icon(icon, size: 22, color: channel.official ? CasaPalette.goldSoft : colors.textSecondary),
    );
  }
}

class _UnreadBadge extends StatelessWidget {
  const _UnreadBadge({required this.count});

  final int count;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: const BoxConstraints(minWidth: 22),
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: CasaPalette.coral,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        count > 99 ? '99+' : '$count',
        textAlign: TextAlign.center,
        style: const TextStyle(
          color: CasaPalette.porcelain,
          fontSize: 12,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}
