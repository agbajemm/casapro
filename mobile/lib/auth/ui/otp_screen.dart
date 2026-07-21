// Stayer OTP entry (core.md /auth/otp/request + /verify, SYNTHESIS 2.4): a
// single numeric field, one-time-code autofill, auto-submit, and a visible
// resend timer. App-free web is the canonical stayer path; this is the optional
// app upgrade.
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/api_error.dart';
import '../../core/config/providers.dart';
import '../../design/design.dart';

class OtpScreen extends ConsumerStatefulWidget {
  const OtpScreen({super.key});

  @override
  ConsumerState<OtpScreen> createState() => _OtpScreenState();
}

enum _OtpStage { email, code }

class _OtpScreenState extends ConsumerState<OtpScreen> {
  final TextEditingController _email = TextEditingController();
  final TextEditingController _code = TextEditingController();
  _OtpStage _stage = _OtpStage.email;
  bool _busy = false;
  String? _error;

  Timer? _resendTimer;
  int _resendIn = 0;

  @override
  void dispose() {
    _email.dispose();
    _code.dispose();
    _resendTimer?.cancel();
    super.dispose();
  }

  void _startResendCountdown() {
    _resendTimer?.cancel();
    setState(() => _resendIn = 30);
    _resendTimer = Timer.periodic(const Duration(seconds: 1), (Timer t) {
      if (_resendIn <= 1) {
        t.cancel();
        setState(() => _resendIn = 0);
      } else {
        setState(() => _resendIn -= 1);
      }
    });
  }

  Future<void> _requestCode() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authControllerProvider.notifier).requestOtp(_email.text.trim());
      if (!mounted) return;
      setState(() => _stage = _OtpStage.code);
      _startResendCountdown();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify(String code) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authControllerProvider.notifier).verifyOtp(email: _email.text.trim(), code: code);
      // Router redirect lands the stayer surface on success.
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.code == ApiErrorCode.validationFailed || e.code == ApiErrorCode.unauthenticated
            ? 'That code did not match. Check it and try again.'
            : e.message;
        _code.clear();
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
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
                  child: _stage == _OtpStage.email
                      ? _buildEmailStage(context, colors)
                      : _buildCodeStage(context, colors),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmailStage(BuildContext context, CasaColors colors) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        Text('Your stay', style: Theme.of(context).textTheme.displaySmall),
        const SizedBox(height: CasaSpace.sm),
        Text(
          'Enter the email on your booking and we will send you a code.',
          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
        ),
        const SizedBox(height: CasaSpace.xl),
        CasaTextField(
          label: 'Booking email',
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          autofillHints: const <String>[AutofillHints.email],
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _requestCode(),
          enabled: !_busy,
        ),
        if (_error != null) _errorRow(_error!),
        const SizedBox(height: CasaSpace.xl),
        CasaButton(label: 'Send my code', loading: _busy, onPressed: _busy ? null : _requestCode),
      ],
    );
  }

  Widget _buildCodeStage(BuildContext context, CasaColors colors) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        Text('Enter your code', style: Theme.of(context).textTheme.displaySmall),
        const SizedBox(height: CasaSpace.sm),
        Text(
          'We sent a 6 digit code to ${_email.text.trim()}.',
          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
        ),
        const SizedBox(height: CasaSpace.xl),
        CasaOtpField(
          controller: _code,
          onCompleted: _verify,
          enabled: !_busy,
        ),
        if (_error != null) _errorRow(_error!),
        const SizedBox(height: CasaSpace.lg),
        Align(
          alignment: Alignment.center,
          child: _resendIn > 0
              ? Text(
                  'Resend in ${_resendIn}s',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                )
              : TextButton(
                  onPressed: _busy ? null : _requestCode,
                  child: const Text('Resend code'),
                ),
        ),
      ],
    );
  }

  Widget _errorRow(String message) => Padding(
        padding: const EdgeInsets.only(top: CasaSpace.lg),
        child: Row(
          children: <Widget>[
            const Icon(Icons.error_outline, color: CasaPalette.coral, size: 18),
            const SizedBox(width: CasaSpace.sm),
            Expanded(
              child: Text(message, style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption)),
            ),
          ],
        ),
      );
}
