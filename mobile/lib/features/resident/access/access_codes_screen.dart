// Visitor access codes: the resident's minted codes with an honest offline stamp
// and a single primary action (Invite guest) that opens the mint flow.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'access_controller.dart';
import 'access_models.dart';
import 'code_detail_screen.dart';
import 'mint_code_screen.dart';

class AccessCodesScreen extends ConsumerStatefulWidget {
  const AccessCodesScreen({super.key});

  @override
  ConsumerState<AccessCodesScreen> createState() => _AccessCodesScreenState();
}

class _AccessCodesScreenState extends ConsumerState<AccessCodesScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(accessControllerProvider.notifier).load();
    });
  }

  Future<void> _openMint() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => const MintCodeScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final AccessState state = ref.watch(accessControllerProvider);
    return ResidentPage(
      title: 'Visitor codes',
      floatingAction: FloatingActionButton.extended(
        onPressed: _openMint,
        backgroundColor: CasaPalette.gold,
        foregroundColor: CasaPalette.ink,
        icon: const Icon(Icons.add),
        label: const Text('Invite guest'),
      ),
      body: _body(state),
    );
  }

  Widget _body(AccessState state) {
    if (state.loading && state.codes.isEmpty) {
      return const ResidentListSkeleton();
    }
    if (state.error != null && state.codes.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(accessControllerProvider.notifier).load(),
      );
    }
    if (state.isEmpty) {
      return ResidentMessageState(
        icon: Icons.qr_code_2,
        title: 'No visitor codes yet',
        message: 'Invite a guest and we will mint a time-boxed code plus a QR for the gate.',
        actionLabel: 'Invite guest',
        onAction: _openMint,
      );
    }
    return RefreshIndicator(
      onRefresh: () => ref.read(accessControllerProvider.notifier).load(),
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, 96),
        itemCount: state.codes.length + (state.fromCache ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
        itemBuilder: (BuildContext context, int index) {
          if (state.fromCache && index == 0) {
            return Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.xs),
              child: SyncStamp(
                label: 'Offline: last saved ${formatRelative(state.cachedAt)}',
                warn: true,
              ),
            );
          }
          final AccessCode code = state.codes[index - (state.fromCache ? 1 : 0)];
          return _CodeTile(
            code: code,
            onTap: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(builder: (_) => CodeDetailScreen(codeId: code.id)),
            ),
          );
        },
      ),
    );
  }
}

class _CodeTile extends StatelessWidget {
  const _CodeTile({required this.code, required this.onTap});

  final AccessCode code;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onTap,
      child: Row(
        children: <Widget>[
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  code.visitorName ?? accessTypeLabel(code.type),
                  style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 2),
                Text(
                  code.code,
                  style: const TextStyle(
                    fontFamily: CasaFonts.mono,
                    fontSize: CasaTextSizes.titleSmall,
                    letterSpacing: 4,
                    color: CasaPalette.goldSoft,
                  ),
                ),
                if (code.window?.endsAt != null) ...<Widget>[
                  const SizedBox(height: 2),
                  Text(
                    'Valid until ${formatLocalDateTime(code.window!.endsAt)}',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                  ),
                ],
              ],
            ),
          ),
          StatusChip(
            status: code.isActive ? CasaStatus.positive : CasaStatus.neutral,
            label: code.isActive ? 'Active' : _titleCase(code.status),
          ),
        ],
      ),
    );
  }
}

String _titleCase(String s) => s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
