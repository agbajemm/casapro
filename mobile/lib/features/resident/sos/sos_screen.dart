// SOS: a held-to-fire panic button (access.md 2.6, SYNTHESIS 2.4). The hold IS
// the deliberate affordance (no accidental taps); firing raises the alert and
// shows an honest acknowledgment. A heavy haptic confirms the raise.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/hold_to_activate.dart';
import '../common/resident_page.dart';
import 'sos_repository.dart';

class SosScreen extends ConsumerStatefulWidget {
  const SosScreen({super.key});

  @override
  ConsumerState<SosScreen> createState() => _SosScreenState();
}

class _SosScreenState extends ConsumerState<SosScreen> {
  bool _raising = false;
  SosResult? _raised;
  String? _error;

  Future<void> _fire() async {
    if (_raising) return;
    setState(() {
      _raising = true;
      _error = null;
    });
    try {
      final SosResult result = await ref.read(sosRepositoryProvider).raise();
      await HapticFeedback.heavyImpact();
      if (!mounted) return;
      setState(() {
        _raised = result;
        _raising = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _raising = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ResidentPage(
      title: 'Emergency SOS',
      body: Padding(
        padding: const EdgeInsets.all(CasaSpace.xl),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            const SizedBox(height: CasaSpace.xl),
            Icon(
              _raised == null ? Icons.emergency_outlined : Icons.check_circle_outline,
              size: 56,
              color: _raised == null ? CasaPalette.coral : CasaPalette.jade,
            ),
            const SizedBox(height: CasaSpace.lg),
            Text(
              _raised == null ? 'Raise an emergency alert' : 'Help is on the way',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.headlineMedium,
            ),
            const SizedBox(height: CasaSpace.sm),
            Text(
              _raised == null
                  ? 'Hold the button below to alert security and the gate at once. Use this only in a real emergency.'
                  : 'Security and the gate have been alerted. Stay where you are if it is safe to do so.',
              textAlign: TextAlign.center,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
            ),
            const SizedBox(height: CasaSpace.xxl),
            if (_raised != null)
              StatusChip(
                status: CasaStatus.positive,
                label: 'Alert sent ${formatLocalTime(_raised!.raisedAt)}',
              )
            else if (_raising)
              const Center(child: CircularProgressIndicator(color: CasaPalette.coral))
            else
              HoldToActivate(
                label: 'Hold to send SOS',
                icon: Icons.warning_amber_rounded,
                ringColor: CasaPalette.coral,
                onActivate: _fire,
              ),
            if (_error != null) ...<Widget>[
              const SizedBox(height: CasaSpace.md),
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
