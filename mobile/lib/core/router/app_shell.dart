// Resident shell (F1 scaffold): AmbientField background, a header carrying the
// EstateSwitcher and the notifications bell, and a glass tier-2 bottom nav with
// the four frames F2 fills (Home, Pay, Badge, More). Notifications polling
// starts when the shell mounts and stops when it unmounts.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../auth/ui/estate_switcher.dart';
import '../../design/design.dart';
import '../notifications/notifications_controller.dart';
import 'routes.dart';

class ResidentShell extends ConsumerStatefulWidget {
  const ResidentShell({required this.navigationShell, super.key});

  final StatefulNavigationShell navigationShell;

  @override
  ConsumerState<ResidentShell> createState() => _ResidentShellState();
}

class _ResidentShellState extends ConsumerState<ResidentShell> {
  @override
  void initState() {
    super.initState();
    // Kick off the notifications poll once the shell is up.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(notificationsControllerProvider.notifier).start();
    });
  }

  void _goTab(int index) {
    widget.navigationShell.goBranch(index, initialLocation: index == widget.navigationShell.currentIndex);
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final int unread = ref.watch(notificationsControllerProvider.select((NotificationsState s) => s.unreadCount));

    return Scaffold(
      body: AmbientField(
        child: SafeArea(
          bottom: false,
          child: Column(
            children: <Widget>[
              _Header(unread: unread),
              Expanded(child: widget.navigationShell),
            ],
          ),
        ),
      ),
      bottomNavigationBar: _GlassNavBar(
        currentIndex: widget.navigationShell.currentIndex,
        onTap: _goTab,
        colors: colors,
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({required this.unread});

  final int unread;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.md, CasaSpace.lg, CasaSpace.sm),
      child: Row(
        children: <Widget>[
          const Flexible(child: EstateSwitcher()),
          const Spacer(),
          Stack(
            clipBehavior: Clip.none,
            children: <Widget>[
              IconButton(
                icon: Icon(Icons.notifications_none, color: colors.textPrimary),
                tooltip: 'Notifications',
                onPressed: () => context.push(AppRoutes.notifications),
              ),
              if (unread > 0)
                Positioned(
                  right: 6,
                  top: 6,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                    decoration: BoxDecoration(
                      color: CasaPalette.coral,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    constraints: const BoxConstraints(minWidth: 16),
                    child: Text(
                      unread > 99 ? '99+' : '$unread',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: CasaPalette.porcelain,
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _GlassNavBar extends StatelessWidget {
  const _GlassNavBar({required this.currentIndex, required this.onTap, required this.colors});

  final int currentIndex;
  final ValueChanged<int> onTap;
  final CasaColors colors;

  static const List<({IconData icon, String label})> _tabs = <({IconData icon, String label})>[
    (icon: Icons.home_outlined, label: 'Home'),
    (icon: Icons.payments_outlined, label: 'Pay'),
    (icon: Icons.badge_outlined, label: 'Badge'),
    (icon: Icons.more_horiz, label: 'More'),
  ];

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, 0, CasaSpace.lg, CasaSpace.sm),
        child: GlassPanel(
          tier: GlassTier.tier2,
          padding: const EdgeInsets.symmetric(vertical: CasaSpace.sm),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: <Widget>[
              for (int i = 0; i < _tabs.length; i++)
                _NavItem(
                  icon: _tabs[i].icon,
                  label: _tabs[i].label,
                  selected: i == currentIndex,
                  onTap: () => onTap(i),
                  colors: colors,
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NavItem extends StatelessWidget {
  const _NavItem({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
    required this.colors,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;
  final CasaColors colors;

  @override
  Widget build(BuildContext context) {
    final Color tint = selected ? CasaPalette.gold : colors.textSecondary;
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.xs),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(icon, color: tint, size: 24),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                color: tint,
                fontSize: 11,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
