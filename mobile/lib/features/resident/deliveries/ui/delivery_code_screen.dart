// The expect-a-delivery result: the signature code-mint animation, the code's QR,
// and the share sheet the resident forwards to the courier. The code lives in the
// delivery list (state cached offline; the code itself is live-session only) so
// the resident can reopen and re-share it from the delivery detail.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';
import '../../common/formatting.dart';
import '../../common/qr_view.dart';
import '../../common/resident_page.dart';
import '../../access/widgets/code_mint.dart';
import '../delivery_models.dart';
import 'widgets/share_sheet.dart';

class DeliveryCodeScreen extends StatelessWidget {
  const DeliveryCodeScreen({required this.delivery, super.key});

  final Delivery delivery;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final DeliveryCode? code = delivery.code;
    final DateTime? until = code?.window?.to ?? delivery.expectedWindow?.to;

    return ResidentPage(
      title: 'Delivery code',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          Text(
            delivery.vendor == null || delivery.vendor!.isEmpty
                ? 'Your delivery code is ready.'
                : 'Your code for ${delivery.vendor} is ready.',
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.headlineMedium,
          ),
          const SizedBox(height: CasaSpace.sm),
          Text(
            'Forward it to your courier. They show it at the gate on arrival.',
            textAlign: TextAlign.center,
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.xl),
          if (code != null) CodeMintDisplay(code: code.code),
          const SizedBox(height: CasaSpace.xl),
          if (code?.qrToken != null)
            Center(child: QrView(payload: code!.qrToken!, caption: 'Or let the gate scan this QR')),
          const SizedBox(height: CasaSpace.lg),
          if (until != null)
            Center(
              child: Text(
                'Valid until ${formatLocalDateTime(until)}',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
            ),
          const SizedBox(height: CasaSpace.xl),
          CasaButton(
            label: 'Forward to courier',
            icon: Icons.ios_share,
            onPressed: () => showDeliveryShareSheet(context, delivery),
          ),
          const SizedBox(height: CasaSpace.sm),
          CasaButton(
            label: 'Done',
            variant: CasaButtonVariant.ghost,
            onPressed: () => Navigator.of(context).pop(),
          ),
        ],
      ),
    );
  }
}
