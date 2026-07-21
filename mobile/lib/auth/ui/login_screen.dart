// Resident/staff password login (core.md POST /auth/login). One primary action,
// warm sentence-case copy, on-token glass, honest error state. A privileged
// account that must complete TOTP is routed to the step-up screen.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../api/api_error.dart';
import '../../core/config/providers.dart';
import '../../core/router/routes.dart';
import '../../design/design.dart';
import '../auth_state.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final TextEditingController _email = TextEditingController();
  final TextEditingController _password = TextEditingController();
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_submitting) return;
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ref.read(authControllerProvider.notifier).login(
            email: _email.text.trim(),
            password: _password.text,
          );
      if (!mounted) return;
      if (ref.read(authControllerProvider).phase == AuthPhase.totpRequired) {
        context.go(AppRoutes.stepUp);
      }
      // On success the router redirect lands the resident shell.
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.code == ApiErrorCode.conflict && e.fields['totp'] == 'required') {
        context.go(AppRoutes.stepUp);
        return;
      }
      setState(() => _error = _messageFor(e));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  String _messageFor(ApiException e) {
    switch (e.code) {
      case ApiErrorCode.unauthenticated:
        return 'That email and password do not match. Please try again.';
      case ApiErrorCode.throttled:
        return 'Too many attempts. Please wait a moment and try again.';
      case ApiErrorCode.offline:
        return e.message;
      default:
        return e.message;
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
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      Text('Welcome back', style: Theme.of(context).textTheme.displaySmall),
                      const SizedBox(height: CasaSpace.sm),
                      Text(
                        'Sign in to your estate.',
                        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
                      ),
                      const SizedBox(height: CasaSpace.xl),
                      CasaTextField(
                        label: 'Email',
                        controller: _email,
                        keyboardType: TextInputType.emailAddress,
                        autofillHints: const <String>[AutofillHints.username, AutofillHints.email],
                        textInputAction: TextInputAction.next,
                        enabled: !_submitting,
                      ),
                      const SizedBox(height: CasaSpace.lg),
                      CasaTextField(
                        label: 'Password',
                        controller: _password,
                        obscureText: true,
                        autofillHints: const <String>[AutofillHints.password],
                        textInputAction: TextInputAction.done,
                        onSubmitted: (_) => _submit(),
                        enabled: !_submitting,
                      ),
                      if (_error != null) ...<Widget>[
                        const SizedBox(height: CasaSpace.lg),
                        Row(
                          children: <Widget>[
                            const Icon(Icons.error_outline, color: CasaPalette.coral, size: 18),
                            const SizedBox(width: CasaSpace.sm),
                            Expanded(
                              child: Text(
                                _error!,
                                style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption),
                              ),
                            ),
                          ],
                        ),
                      ],
                      const SizedBox(height: CasaSpace.xl),
                      CasaButton(
                        label: 'Sign in',
                        loading: _submitting,
                        onPressed: _submitting ? null : _submit,
                      ),
                      const SizedBox(height: CasaSpace.md),
                      TextButton(
                        onPressed: _submitting ? null : () => context.go(AppRoutes.otp),
                        child: Text(
                          'I have a booking code instead',
                          style: TextStyle(color: colors.textSecondary),
                        ),
                      ),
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
