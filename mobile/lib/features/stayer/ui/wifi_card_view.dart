// The booking WiFi card with reveal-on-hold and a native WiFi QR (SYNTHESIS
// 2.4). The plaintext password is fetched on hold, held in memory for the display
// session only, shown while the press is held, and never persisted or cached
// (SECURITY.md F-mobile 10). A native WiFi QR (`WIFI:...`) lets the phone join
// directly; before reveal the QR carries no password (the join prompts for it).
//
// Honest degradation: an expired card (checkout) renders visually expired and
// refuses reveal; a 403 (scope) or 409 (expired) reveal shows a designed state,
// never a silent retry.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../models/stay_models.dart';
import '../qr/casa_qr.dart';
import '../state/stay_controller.dart';
import 'stayer_welcome_screen.dart' show ExpiryChip;

class WifiCardView extends ConsumerStatefulWidget {
  const WifiCardView({required this.card, super.key});

  final StayWifiCard card;

  @override
  ConsumerState<WifiCardView> createState() => _WifiCardViewState();
}

class _WifiCardViewState extends ConsumerState<WifiCardView> {
  WifiReveal? _reveal; // in-memory only, never persisted
  bool _held = false;
  bool _busy = false;
  String? _error;

  bool get _expired => widget.card.isExpired;
  bool get _canReveal => !_expired && widget.card.credentialId != null;

  Future<void> _startReveal() async {
    if (!_canReveal || _busy) {
      if (_canReveal) setState(() => _held = true);
      return;
    }
    setState(() {
      _held = true;
      _error = null;
    });
    if (_reveal != null) {
      HapticFeedback.mediumImpact();
      return; // already fetched this session; just show it while held
    }
    setState(() => _busy = true);
    try {
      final WifiReveal reveal =
          await ref.read(stayRepositoryProvider).revealWifi(credentialId: widget.card.credentialId!);
      if (!mounted) return;
      HapticFeedback.mediumImpact();
      setState(() => _reveal = reveal);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _held = false;
        _error = switch (e.code) {
          ApiErrorCode.conflict => 'This WiFi card has expired.',
          ApiErrorCode.forbidden => 'Ask your host to share the WiFi password.',
          _ => e.message,
        };
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _endReveal() {
    if (!mounted) return;
    setState(() => _held = false);
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final StayWifiCard card = widget.card;
    final bool showing = _held && _reveal != null;
    final String qrPayload = showing ? _reveal!.wifiQrFull : _sanitizeQr(card.wifiQr);

    return Opacity(
      opacity: _expired ? 0.55 : 1,
      child: GlassPanel(
        tier: GlassTier.tier2,
        textHeavy: true,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const Icon(Icons.wifi, size: 20, color: CasaPalette.goldSoft),
                const SizedBox(width: CasaSpace.sm),
                Text('WiFi', style: Theme.of(context).textTheme.titleLarge),
                const Spacer(),
                ExpiryChip(expiresAt: card.expiresAt, expiredOverride: _expired),
              ],
            ),
            const SizedBox(height: CasaSpace.md),
            _row(context, 'Network', card.ssid, colors),
            const SizedBox(height: CasaSpace.sm),
            _passwordRow(context, showing, colors),
            if (_error != null) ...<Widget>[
              const SizedBox(height: CasaSpace.sm),
              Row(
                children: <Widget>[
                  const Icon(Icons.info_outline, size: 16, color: CasaPalette.amber),
                  const SizedBox(width: CasaSpace.xs),
                  Expanded(
                    child: Text(
                      _error!,
                      style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.caption),
                    ),
                  ),
                ],
              ),
            ],
            if (!_expired) ...<Widget>[
              const SizedBox(height: CasaSpace.md),
              Center(child: CasaQr(data: qrPayload, size: 176, semanticLabel: 'WiFi join QR')),
              const SizedBox(height: CasaSpace.xs),
              Center(
                child: Text(
                  showing ? 'Scan to join automatically.' : 'Scan to join, then enter the password.',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _row(BuildContext context, String label, String value, CasaColors colors) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        SizedBox(
          width: 88,
          child: Text(label, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall)),
        ),
        Expanded(
          child: SelectableText(
            value,
            style: const TextStyle(fontFamily: CasaFonts.mono, fontSize: CasaTextSizes.bodySmall),
          ),
        ),
      ],
    );
  }

  Widget _passwordRow(BuildContext context, bool showing, CasaColors colors) {
    if (_expired) {
      return _row(context, 'Password', 'Expired at checkout', colors);
    }
    if (!_canReveal) {
      return _row(context, 'Password', 'Ask your host to share it', colors);
    }
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: <Widget>[
        SizedBox(
          width: 88,
          child: Text('Password', style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall)),
        ),
        Expanded(
          child: showing
              ? SelectableText(
                  _reveal!.password,
                  style: const TextStyle(
                    fontFamily: CasaFonts.mono,
                    fontSize: CasaTextSizes.body,
                    fontWeight: FontWeight.w600,
                    color: CasaPalette.goldSoft,
                  ),
                )
              : Text(
                  '••••••••',
                  style: TextStyle(fontFamily: CasaFonts.mono, fontSize: CasaTextSizes.body, color: colors.textSecondary),
                ),
        ),
        GestureDetector(
          onLongPressStart: (_) => _startReveal(),
          onLongPressEnd: (_) => _endReveal(),
          onLongPressCancel: _endReveal,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
            decoration: BoxDecoration(
              color: colors.fill1,
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: colors.hairline),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                if (_busy)
                  const SizedBox(
                    width: 14,
                    height: 14,
                    child: CircularProgressIndicator(strokeWidth: 2, color: CasaPalette.goldSoft),
                  )
                else
                  Icon(showing ? Icons.visibility : Icons.visibility_off, size: 16, color: colors.textPrimary),
                const SizedBox(width: CasaSpace.xs),
                Text(
                  showing ? 'Holding' : 'Hold to reveal',
                  style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.caption),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  /// Strips a `REVEAL` placeholder out of the base QR so a pre-reveal scan joins
  /// the SSID and prompts for the password instead of joining with literal text.
  String _sanitizeQr(String raw) => raw.replaceAll('P:REVEAL', 'P:');
}
