// The two-stage Connectivity Card (wifi.md 3.3/3.4, SYNTHESIS 2.4):
//   Stage 1: SSID + instructions + native join QR (empty password segment).
//   Stage 2: after a successful reveal-on-hold, the plaintext password and the
//            ready-to-join `wifi_qr_full`.
// No plaintext is shown or cached before a successful reveal (SECURITY.md
// F-mobile 10). The reveal lives only in THIS widget's state (the display
// session): scrolling away or leaving the screen drops it; it is never persisted.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../api/api_error.dart';
import '../../../../api/models/wifi_card.dart';
import '../../../../design/design.dart';
import '../../common/formatting.dart';
import '../../common/hold_to_activate.dart';
import '../../common/qr_view.dart';
import '../wifi_controller.dart';
import '../wifi_repository.dart';

typedef WifiRevealFn = Future<WifiReveal> Function(int credentialId);

class WifiCardView extends ConsumerStatefulWidget {
  const WifiCardView({required this.card, this.onReveal, super.key});

  final WifiCard card;

  /// Injectable reveal (tests pass a fake; production uses the repository).
  final WifiRevealFn? onReveal;

  @override
  ConsumerState<WifiCardView> createState() => _WifiCardViewState();
}

class _WifiCardViewState extends ConsumerState<WifiCardView> {
  WifiReveal? _reveal;
  bool _revealing = false;
  String? _error;

  Future<void> _doReveal() async {
    final int? credentialId = widget.card.credentialId;
    if (credentialId == null || _revealing) return;
    setState(() {
      _revealing = true;
      _error = null;
    });
    final WifiRevealFn fn = widget.onReveal ?? ref.read(wifiRepositoryProvider).reveal;
    try {
      final WifiReveal reveal = await fn(credentialId);
      if (!mounted) return;
      setState(() {
        _reveal = reveal;
        _revealing = false;
      });
      // Best-effort haptic; never let it block or fail the reveal.
      try {
        await HapticFeedback.selectionClick();
      } catch (_) {}
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _revealing = false;
        _error = e.stepUpRequired
            ? 'This network needs extra verification before the password can be shown.'
            : e.message;
      });
    }
  }

  void _hide() => setState(() => _reveal = null);

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final WifiCard card = widget.card;
    final bool expired = card.isExpired;

    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              const Icon(Icons.wifi, color: CasaPalette.goldSoft, size: 20),
              const SizedBox(width: CasaSpace.sm),
              Expanded(
                child: Text(card.ssid, style: Theme.of(context).textTheme.titleLarge),
              ),
              if (expired)
                const StatusChip(status: CasaStatus.caution, label: 'Expired')
              else
                StatusChip(status: CasaStatus.info, label: card.securityType),
            ],
          ),
          if (card.expiresAt != null) ...<Widget>[
            const SizedBox(height: CasaSpace.xs),
            Text(
              expired
                  ? 'This network is no longer available.'
                  : 'Available until ${formatLocalDateTime(card.expiresAt)}',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
          const SizedBox(height: CasaSpace.md),
          _instructions(colors),
          const SizedBox(height: CasaSpace.lg),
          Center(
            child: QrView(
              payload: _reveal?.wifiQrFull ?? card.wifiQr,
              size: 180,
              caption: _reveal == null
                  ? 'Scan to join (password entered on the device)'
                  : 'Scan to join instantly',
            ),
          ),
          const SizedBox(height: CasaSpace.lg),
          if (!card.hasPassword)
            Text(
              'This is an open network. No password needed.',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            )
          else if (expired)
            Text(
              'The password is no longer available for this card.',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            )
          else if (_reveal != null)
            _revealed(colors)
          else
            _revealControl(colors),
          if (_error != null) ...<Widget>[
            const SizedBox(height: CasaSpace.sm),
            Text(_error!, style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption)),
          ],
        ],
      ),
    );
  }

  Widget _instructions(CasaColors colors) {
    // Instructions are server rich text; F2 renders the stripped text only (no
    // HTML interpretation: SECURITY.md F-mobile 19). A dedicated SanitizedHtml
    // renderer is deferred (docs/qa/REQUESTS.md); plain text is the safe interim.
    final String? html = widget.card.instructionsHtml;
    if (html == null || html.isEmpty) return const SizedBox.shrink();
    final String text = html.replaceAll(RegExp(r'<[^>]*>'), ' ').replaceAll(RegExp(r'\s+'), ' ').trim();
    if (text.isEmpty) return const SizedBox.shrink();
    return Text(text, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall));
  }

  Widget _revealControl(CasaColors colors) {
    if (widget.card.credentialId == null || !widget.card.canReveal) {
      return Text(
        'Ask your estate office for this network password.',
        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
      );
    }
    if (_revealing) {
      return Row(
        children: const <Widget>[
          SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)),
          SizedBox(width: CasaSpace.sm),
          Text('Revealing...'),
        ],
      );
    }
    return HoldToActivate(
      label: 'Hold to reveal password',
      icon: Icons.lock_outline,
      onActivate: _doReveal,
    );
  }

  Widget _revealed(CasaColors colors) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Text('Password', style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
        const SizedBox(height: 4),
        Row(
          children: <Widget>[
            Expanded(
              child: SelectableText(
                _reveal!.password,
                style: const TextStyle(
                  fontFamily: CasaFonts.mono,
                  fontSize: CasaTextSizes.titleSmall,
                  color: CasaPalette.goldSoft,
                ),
              ),
            ),
            IconButton(
              tooltip: 'Copy',
              icon: Icon(Icons.copy, size: 18, color: colors.textSecondary),
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: _reveal!.password));
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Password copied')),
                  );
                }
              },
            ),
            IconButton(
              tooltip: 'Hide',
              icon: Icon(Icons.visibility_off, size: 18, color: colors.textSecondary),
              onPressed: _hide,
            ),
          ],
        ),
      ],
    );
  }
}
