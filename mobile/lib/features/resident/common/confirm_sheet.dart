// Confirmation step for money and access actions (F2 law, SYNTHESIS 2.4: confirm
// on money and access). A glass tier-3 sheet summarising exactly what will
// happen, with a single primary confirm and a quiet cancel. Returns true only
// when the resident confirms.
import 'package:flutter/material.dart';

import '../../../design/design.dart';

Future<bool> showConfirmSheet(
  BuildContext context, {
  required String title,
  required String message,
  required String confirmLabel,
  String cancelLabel = 'Not now',
  CasaButtonVariant confirmVariant = CasaButtonVariant.primary,
  Widget? detail,
}) async {
  final bool? result = await showModalBottomSheet<bool>(
    context: context,
    backgroundColor: Colors.transparent,
    isScrollControlled: true,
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
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(title, style: Theme.of(sheetContext).textTheme.headlineMedium),
                const SizedBox(height: CasaSpace.sm),
                Text(
                  message,
                  style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall),
                ),
                if (detail != null) ...<Widget>[
                  const SizedBox(height: CasaSpace.md),
                  detail,
                ],
                const SizedBox(height: CasaSpace.xl),
                CasaButton(
                  label: confirmLabel,
                  variant: confirmVariant,
                  onPressed: () => Navigator.of(sheetContext).pop(true),
                ),
                const SizedBox(height: CasaSpace.sm),
                CasaButton(
                  label: cancelLabel,
                  variant: CasaButtonVariant.ghost,
                  onPressed: () => Navigator.of(sheetContext).pop(false),
                ),
              ],
            ),
          ),
        ),
      );
    },
  );
  return result ?? false;
}
