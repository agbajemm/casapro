// EstateSwitcher (core.md GET /me/estates). Shows the active estate and, on tap,
// lists every membership so the resident can switch. Switching updates the
// X-Estate-Id the API client sends; membership is always re-verified server-side.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/models/estate.dart';
import '../../core/config/providers.dart';
import '../../design/design.dart';

class EstateSwitcher extends ConsumerWidget {
  const EstateSwitcher({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final EstateMembership? active = ref.watch(authControllerProvider).activeEstate;
    if (active == null) return const SizedBox.shrink();

    final List<EstateMembership> estates = ref.watch(authControllerProvider).estates;

    return GlassPanel(
      tier: GlassTier.tier1,
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
      onTap: estates.length > 1 ? () => _openSheet(context, ref, estates, active) : null,
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          const Icon(Icons.apartment, size: 18, color: CasaPalette.gold),
          const SizedBox(width: CasaSpace.sm),
          Flexible(
            child: Text(
              active.name,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: colors.textPrimary,
                fontWeight: FontWeight.w600,
                fontSize: CasaTextSizes.bodySmall,
              ),
            ),
          ),
          if (estates.length > 1) ...<Widget>[
            const SizedBox(width: CasaSpace.xs),
            Icon(Icons.expand_more, size: 18, color: colors.textSecondary),
          ],
        ],
      ),
    );
  }

  void _openSheet(
    BuildContext context,
    WidgetRef ref,
    List<EstateMembership> estates,
    EstateMembership active,
  ) {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (BuildContext sheetContext) {
        final CasaColors colors = CasaTheme.of(sheetContext).colors;
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(CasaSpace.lg),
            child: GlassPanel(
              tier: GlassTier.tier3,
              textHeavy: true,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  Padding(
                    padding: const EdgeInsets.only(bottom: CasaSpace.md),
                    child: Text('Your estates',
                        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
                  ),
                  for (final EstateMembership e in estates)
                    ListTile(
                      title: Text(e.name, style: TextStyle(color: colors.textPrimary)),
                      trailing: e.estateId == active.estateId
                          ? const Icon(Icons.check_circle, color: CasaPalette.jade)
                          : null,
                      onTap: () {
                        ref.read(authControllerProvider.notifier).selectEstate(e.estateId);
                        Navigator.of(sheetContext).pop();
                      },
                    ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
