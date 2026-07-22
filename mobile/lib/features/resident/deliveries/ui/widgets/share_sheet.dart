// The delivery-code share sheet (F6 DoD: "returns the delivery code with a share
// sheet, WhatsApp/SMS forward"). A glass tier-3 sheet that presents the code and
// a ready-to-forward message the resident pastes into WhatsApp or SMS to the
// courier.
//
// STAND-IN NOTE (docs/qa/REQUESTS.md): the F1 package set has no `share_plus` /
// `url_launcher` (both orchestrator-owned pubspec), so the native OS share sheet
// and a direct wa.me / sms: launch are not expressible yet. This degrades
// honestly to copy actions (the same pattern F2 used for the QR encoder and
// checkout handoff); when the plugins land only this file changes. Nothing about
// the code is faked and no gate flow depends on a native share.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../../../design/design.dart';
import '../../../common/formatting.dart';
import '../../delivery_models.dart';

/// Builds the courier-forward message for a minted delivery code.
String deliveryForwardMessage(Delivery delivery) {
  final String vendor = (delivery.vendor == null || delivery.vendor!.isEmpty) ? 'my delivery' : delivery.vendor!;
  final String code = delivery.code?.code ?? '';
  final String unit = delivery.unitLabel == null ? '' : ' for ${delivery.unitLabel}';
  final DateTime? until = delivery.code?.window?.to ?? delivery.expectedWindow?.to;
  final String validity = until == null ? '' : ' It is valid until ${formatLocalDateTime(until)}.';
  return 'Hello, here is my gate code for $vendor$unit: $code. '
      'Show this code at the estate gate on arrival.$validity';
}

Future<void> showDeliveryShareSheet(BuildContext context, Delivery delivery) async {
  final String code = delivery.code?.code ?? '';
  if (code.isEmpty) return;
  final String message = deliveryForwardMessage(delivery);

  await showModalBottomSheet<void>(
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
                Text('Forward the code', style: Theme.of(sheetContext).textTheme.headlineMedium),
                const SizedBox(height: CasaSpace.xs),
                Text(
                  'Send this code to your courier by WhatsApp or SMS. They show it at the gate.',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
                ),
                const SizedBox(height: CasaSpace.lg),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(vertical: CasaSpace.md),
                  decoration: BoxDecoration(
                    color: colors.fill1,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: colors.hairline),
                  ),
                  child: Text(
                    code,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontFamily: CasaFonts.mono,
                      fontSize: 30,
                      fontWeight: FontWeight.w600,
                      letterSpacing: 8,
                      color: CasaPalette.goldSoft,
                    ),
                  ),
                ),
                const SizedBox(height: CasaSpace.lg),
                CasaButton(
                  label: 'Copy forward message',
                  icon: Icons.chat_outlined,
                  variant: CasaButtonVariant.primary,
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: message));
                    if (sheetContext.mounted) {
                      Navigator.of(sheetContext).pop();
                      ScaffoldMessenger.of(sheetContext).showSnackBar(
                        const SnackBar(content: Text('Message copied, paste it to your courier')),
                      );
                    }
                  },
                ),
                const SizedBox(height: CasaSpace.sm),
                CasaButton(
                  label: 'Copy code only',
                  variant: CasaButtonVariant.ghost,
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: code));
                    if (sheetContext.mounted) {
                      Navigator.of(sheetContext).pop();
                      ScaffoldMessenger.of(sheetContext).showSnackBar(
                        const SnackBar(content: Text('Code copied')),
                      );
                    }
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
