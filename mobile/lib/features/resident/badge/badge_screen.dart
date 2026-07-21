// Badge wallet screen (the Badge tab frame body). Loads the resident's badges,
// designs all states, and pages between badges when a resident has more than one
// active occupancy. Offline is honest: the cached badge is stamped and its
// liveness is suppressed once stale by BadgeCard.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../common/state_views.dart';
import 'badge_controller.dart';
import 'widgets/badge_card.dart';

class BadgeScreen extends ConsumerStatefulWidget {
  const BadgeScreen({super.key});

  @override
  ConsumerState<BadgeScreen> createState() => _BadgeScreenState();
}

class _BadgeScreenState extends ConsumerState<BadgeScreen> {
  final PageController _pager = PageController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(badgeControllerProvider.notifier).load();
    });
  }

  @override
  void dispose() {
    _pager.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final BadgeState state = ref.watch(badgeControllerProvider);

    if (state.loading && state.badges.isEmpty) {
      return const Padding(
        padding: EdgeInsets.all(CasaSpace.lg),
        child: Skeleton(height: 420, radius: 24),
      );
    }

    if (state.error != null && state.badges.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(badgeControllerProvider.notifier).load(),
      );
    }

    if (state.isEmpty) {
      return const ResidentMessageState(
        icon: Icons.badge_outlined,
        title: 'No badge yet',
        message: 'Your verifiable badge appears here once your occupancy is active.',
      );
    }

    final bool multiple = state.badges.length > 1;
    return RefreshIndicator(
      onRefresh: () => ref.read(badgeControllerProvider.notifier).load(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, CasaSpace.xl),
        children: <Widget>[
          if (multiple)
            Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.sm),
              child: Text(
                'You have ${state.badges.length} active badges. Swipe to switch.',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
              ),
            ),
          SizedBox(
            height: 520,
            child: PageView(
              controller: _pager,
              children: <Widget>[
                for (final badge in state.badges)
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 2),
                    child: BadgeCard(badge: badge, fromCache: state.fromCache),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
