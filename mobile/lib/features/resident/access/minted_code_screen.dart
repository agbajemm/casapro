// The mint result: the signature digit-by-digit mint animation, the code's QR,
// and the share/done actions. The code lives in the access list (cached offline)
// so the resident can reopen it later.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/qr_view.dart';
import '../common/resident_page.dart';
import 'access_models.dart';
import 'widgets/code_mint.dart';

class MintedCodeScreen extends StatelessWidget {
  const MintedCodeScreen({required this.code, super.key});

  final AccessCode code;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ResidentPage(
      title: 'Code minted',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          Text(
            code.visitorName == null
                ? 'Your visitor code is ready.'
                : 'A code for ${code.visitorName} is ready.',
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.headlineMedium,
          ),
          const SizedBox(height: CasaSpace.xl),
          CodeMintDisplay(code: code.code),
          const SizedBox(height: CasaSpace.lg),
          Center(
            child: TextButton.icon(
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: code.code));
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Code copied')),
                  );
                }
              },
              icon: const Icon(Icons.copy, size: 16, color: CasaPalette.goldSoft),
              label: const Text('Copy code', style: TextStyle(color: CasaPalette.goldSoft)),
            ),
          ),
          const SizedBox(height: CasaSpace.lg),
          if (code.qrToken != null)
            Center(child: QrView(payload: code.qrToken!, caption: 'Or let the gate scan this QR')),
          const SizedBox(height: CasaSpace.xl),
          if (code.window?.endsAt != null)
            Center(
              child: Text(
                'Valid until ${formatLocalDateTime(code.window!.endsAt)}',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
            ),
          const SizedBox(height: CasaSpace.xl),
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
