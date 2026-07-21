// Step-up screen (core.md 3.6). F1 wires the flow so the surfaces F2/F3 gate can
// arm a 5-minute window; in dev a privileged account can complete step-up with
// its password (SEED_LOGINS.md). This screen handles the login-time TOTP gate
// (totp_required) and can be reused as a modal for sensitive actions later.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/api_error.dart';
import '../../core/config/providers.dart';
import '../../design/design.dart';

class StepUpScreen extends ConsumerStatefulWidget {
  const StepUpScreen({this.method = 'password', super.key});

  /// `password` or `totp`.
  final String method;

  @override
  ConsumerState<StepUpScreen> createState() => _StepUpScreenState();
}

class _StepUpScreenState extends ConsumerState<StepUpScreen> {
  final TextEditingController _code = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authControllerProvider.notifier).stepUp(method: widget.method, code: _code.text.trim());
      // On success the router redirect resumes the guarded surface.
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool totp = widget.method == 'totp';
    return Scaffold(
      body: AmbientField(
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(CasaSpace.xl),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: GlassPanel(
                  tier: GlassTier.tier3,
                  textHeavy: true,
                  padding: const EdgeInsets.all(CasaSpace.xl),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      Text('Confirm it is you', style: Theme.of(context).textTheme.displaySmall),
                      const SizedBox(height: CasaSpace.sm),
                      Text(
                        totp
                            ? 'Enter the 6 digit code from your authenticator app.'
                            : 'Enter your password to continue.',
                        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
                      ),
                      const SizedBox(height: CasaSpace.xl),
                      totp
                          ? CasaOtpField(controller: _code, onCompleted: (_) => _submit(), enabled: !_busy)
                          : CasaTextField(
                              label: 'Password',
                              controller: _code,
                              obscureText: true,
                              textInputAction: TextInputAction.done,
                              onSubmitted: (_) => _submit(),
                              enabled: !_busy,
                            ),
                      if (_error != null) ...<Widget>[
                        const SizedBox(height: CasaSpace.lg),
                        Text(_error!, style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption)),
                      ],
                      const SizedBox(height: CasaSpace.xl),
                      CasaButton(label: 'Confirm', loading: _busy, onPressed: _busy ? null : _submit),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
