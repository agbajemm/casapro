// WiFi Connectivity Cards screen. Cards cache offline (metadata only) with an
// honest staleness stamp. Each card reveals its password on hold in-place.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'widgets/wifi_card_view.dart';
import 'wifi_controller.dart';

class WifiScreen extends ConsumerStatefulWidget {
  const WifiScreen({super.key});

  @override
  ConsumerState<WifiScreen> createState() => _WifiScreenState();
}

class _WifiScreenState extends ConsumerState<WifiScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(wifiControllerProvider.notifier).load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final WifiState state = ref.watch(wifiControllerProvider);
    return ResidentPage(title: 'WiFi', body: _body(state));
  }

  Widget _body(WifiState state) {
    if (state.loading && state.cards.isEmpty) {
      return const ResidentListSkeleton(height: 260, count: 2);
    }
    if (state.error != null && state.cards.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(wifiControllerProvider.notifier).load(),
      );
    }
    if (state.isEmpty) {
      return const ResidentMessageState(
        icon: Icons.wifi,
        title: 'No WiFi cards yet',
        message: 'Your estate WiFi cards appear here with a one-tap join QR.',
      );
    }
    return RefreshIndicator(
      onRefresh: () => ref.read(wifiControllerProvider.notifier).load(),
      child: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          if (state.fromCache)
            Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.md),
              child: SyncStamp(
                label: 'Offline: last saved ${formatRelative(state.cachedAt)}',
                warn: true,
              ),
            ),
          for (final card in state.cards) ...<Widget>[
            WifiCardView(card: card),
            const SizedBox(height: CasaSpace.lg),
          ],
        ],
      ),
    );
  }
}
