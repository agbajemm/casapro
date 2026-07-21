// One-tap house rules (SYNTHESIS 2.4). A bottom sheet fetches the rendered rules
// (`GET /stay/{booking}/house-rules`), shows them as text (never executed markup,
// SECURITY.md 19), takes a typed signature, and records the acceptance with a
// signature and server timestamp (`POST .../house-rules/accept`). A success
// haptic fires on acceptance.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../models/stay_models.dart';
import '../state/stay_controller.dart';

/// Opens the house-rules sheet. Returns when the sheet is dismissed.
Future<void> showHouseRulesSheet(
  BuildContext context,
  WidgetRef ref, {
  required int bookingId,
  required String signatureDefault,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (BuildContext ctx) => _HouseRulesSheet(
      bookingId: bookingId,
      signatureDefault: signatureDefault,
    ),
  );
}

class _HouseRulesSheet extends ConsumerStatefulWidget {
  const _HouseRulesSheet({required this.bookingId, required this.signatureDefault});

  final int bookingId;
  final String signatureDefault;

  @override
  ConsumerState<_HouseRulesSheet> createState() => _HouseRulesSheetState();
}

class _HouseRulesSheetState extends ConsumerState<_HouseRulesSheet> {
  late final TextEditingController _signature =
      TextEditingController(text: widget.signatureDefault);
  HouseRules? _rules;
  bool _loading = true;
  String? _loadError;
  String? _submitError;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _signature.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _loadError = null;
    });
    try {
      final HouseRules rules = await ref.read(stayRepositoryProvider).houseRules(widget.bookingId);
      if (!mounted) return;
      setState(() {
        _rules = rules;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _loadError = e.isOffline ? 'You are offline. Reconnect to read the house rules.' : e.message;
        _loading = false;
      });
    }
  }

  Future<void> _accept() async {
    final String name = _signature.text.trim();
    if (name.isEmpty) {
      setState(() => _submitError = 'Please type your name to sign.');
      return;
    }
    setState(() => _submitError = null);
    final HouseRulesAcceptance? receipt = await ref
        .read(stayControllerProvider.notifier)
        .acceptHouseRules(signatureName: name);
    if (!mounted) return;
    if (receipt != null) {
      HapticFeedback.mediumImpact();
      Navigator.of(context).pop();
    } else {
      final StayViewState s = ref.read(stayControllerProvider);
      setState(() => _submitError = s.errorMessage ?? 'We could not record your acceptance.');
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool busy = ref.watch(stayControllerProvider).houseRulesBusy;
    final double maxHeight = MediaQuery.of(context).size.height * 0.85;

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: maxHeight),
        child: GlassPanel(
          tier: GlassTier.tier3,
          textHeavy: true,
          padding: const EdgeInsets.all(CasaSpace.xl),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: <Widget>[
              Text('House rules', style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: CasaSpace.md),
              Flexible(child: _rulesBody(colors)),
              const SizedBox(height: CasaSpace.lg),
              CasaTextField(
                label: 'Sign with your full name',
                controller: _signature,
                textInputAction: TextInputAction.done,
                enabled: !busy,
              ),
              if (_submitError != null) ...<Widget>[
                const SizedBox(height: CasaSpace.sm),
                Text(
                  _submitError!,
                  style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption),
                ),
              ],
              const SizedBox(height: CasaSpace.lg),
              CasaButton(
                label: 'I accept the house rules',
                variant: CasaButtonVariant.positive,
                loading: busy,
                onPressed: (_loading || _rules == null || busy) ? null : _accept,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _rulesBody(CasaColors colors) {
    if (_loading) {
      return const SkeletonLines(lines: 5);
    }
    if (_loadError != null) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(_loadError!, style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.bodySmall)),
          const SizedBox(height: CasaSpace.sm),
          CasaButton(label: 'Try again', variant: CasaButtonVariant.ghost, expand: false, onPressed: _load),
        ],
      );
    }
    final String body = _rules?.bodyText ?? '';
    return SingleChildScrollView(
      child: Text(
        body.isEmpty ? 'No specific rules were provided for this stay.' : body,
        style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall, height: 1.5),
      ),
    );
  }
}
