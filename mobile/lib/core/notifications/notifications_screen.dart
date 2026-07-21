// Notifications center: delta-merged list, honest empty state, timestamped last
// sync, and an offline banner (never a silent stale read, SYNTHESIS 2.5).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/api_error.dart';
import '../../api/models/notification.dart';
import '../../design/design.dart';
import 'notifications_controller.dart';

class NotificationsScreen extends ConsumerStatefulWidget {
  const NotificationsScreen({super.key});

  @override
  ConsumerState<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends ConsumerState<NotificationsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(notificationsControllerProvider.notifier).refresh(initial: true);
    });
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final NotificationsState state = ref.watch(notificationsControllerProvider);

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        title: const Text('Notifications'),
        actions: <Widget>[
          if (state.unreadCount > 0)
            TextButton(
              onPressed: () => ref.read(notificationsControllerProvider.notifier).refresh(),
              child: const Text('Refresh'),
            ),
        ],
      ),
      extendBodyBehindAppBar: true,
      body: AmbientField(
        child: SafeArea(
          child: RefreshIndicator(
            onRefresh: () => ref.read(notificationsControllerProvider.notifier).refresh(initial: true),
            child: _body(context, state, colors),
          ),
        ),
      ),
    );
  }

  Widget _body(BuildContext context, NotificationsState state, CasaColors colors) {
    if (state.loading && state.items.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: const <Widget>[
          Skeleton(height: 64, radius: 16),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 64, radius: 16),
          SizedBox(height: CasaSpace.md),
          Skeleton(height: 64, radius: 16),
        ],
      );
    }

    if (state.error == ApiErrorCode.offline && state.items.isEmpty) {
      return _centered(
        icon: Icons.wifi_off,
        title: 'You are offline',
        subtitle: 'We will show your notifications as soon as you reconnect.',
        colors: colors,
      );
    }

    if (state.isEmpty) {
      return _centered(
        icon: Icons.notifications_none,
        title: 'You are all caught up',
        subtitle: 'New alerts about money, access and your community will appear here.',
        colors: colors,
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(CasaSpace.lg),
      itemCount: state.items.length + 1,
      separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
      itemBuilder: (BuildContext context, int index) {
        if (index == state.items.length) {
          return _syncStamp(state.lastSyncedAt, colors);
        }
        final NotificationItem n = state.items[index];
        return _NotificationTile(
          item: n,
          onTap: () => ref.read(notificationsControllerProvider.notifier).markRead(n.id),
        );
      },
    );
  }

  Widget _syncStamp(DateTime? at, CasaColors colors) {
    if (at == null) return const SizedBox.shrink();
    final DateTime local = at.toLocal();
    final String hh = local.hour.toString().padLeft(2, '0');
    final String mm = local.minute.toString().padLeft(2, '0');
    return Padding(
      padding: const EdgeInsets.only(top: CasaSpace.md),
      child: Center(
        child: Text(
          'Last updated $hh:$mm',
          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
        ),
      ),
    );
  }

  Widget _centered({
    required IconData icon,
    required String title,
    required String subtitle,
    required CasaColors colors,
  }) {
    return ListView(
      children: <Widget>[
        SizedBox(height: MediaQuery.of(context).size.height * 0.25),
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

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item, required this.onTap});

  final NotificationItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onTap,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 8,
            height: 8,
            margin: const EdgeInsets.only(top: 6, right: CasaSpace.md),
            decoration: BoxDecoration(
              color: item.isUnread ? CasaPalette.gold : Colors.transparent,
              shape: BoxShape.circle,
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  item.title,
                  style: TextStyle(
                    color: colors.textPrimary,
                    fontWeight: item.isUnread ? FontWeight.w700 : FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  item.body,
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
