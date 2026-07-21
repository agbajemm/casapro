// Mint a visitor code. One primary action (Mint code) with a confirmation step
// (access action, SYNTHESIS 2.4). On success: a medium-impact haptic and the
// digit-by-digit mint animation on the result screen. Creation is IDEMPOTENT at
// the repository, so a double tap never mints twice.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/confirm_sheet.dart';
import '../common/resident_page.dart';
import 'access_controller.dart';
import 'access_models.dart';
import 'minted_code_screen.dart';

class MintCodeScreen extends ConsumerStatefulWidget {
  const MintCodeScreen({super.key});

  @override
  ConsumerState<MintCodeScreen> createState() => _MintCodeScreenState();
}

class _MintCodeScreenState extends ConsumerState<MintCodeScreen> {
  final TextEditingController _name = TextEditingController();
  final TextEditingController _phone = TextEditingController();
  AccessCodeType _type = AccessCodeType.single;
  int _validHours = 6;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final String who = _name.text.trim().isEmpty ? 'your guest' : _name.text.trim();
    final bool ok = await showConfirmSheet(
      context,
      title: 'Mint a gate code',
      message:
          'We will create a ${accessTypeLabel(_type).toLowerCase()} code for $who, valid for the next $_validHours hours.',
      confirmLabel: 'Mint code',
    );
    if (!ok || !mounted) return;

    setState(() {
      _submitting = true;
      _error = null;
    });
    final DateTime now = DateTime.now();
    try {
      final AccessCode code = await ref.read(accessControllerProvider.notifier).mint(
            type: _type,
            purpose: 'visitor',
            visitorName: _name.text.trim(),
            visitorPhone: _phone.text.trim(),
            startsAt: now,
            endsAt: now.add(Duration(hours: _validHours)),
            maxUses: _type == AccessCodeType.multi ? 5 : null,
            schedule: _type == AccessCodeType.recurring
                ? <String, dynamic>{
                    'days': <String>['mon', 'tue', 'wed', 'thu', 'fri'],
                    'from': '07:00',
                    'to': '19:00',
                  }
                : null,
          );
      await HapticFeedback.mediumImpact();
      if (!mounted) return;
      await Navigator.of(context).pushReplacement<void, void>(
        MaterialPageRoute<void>(builder: (_) => MintedCodeScreen(code: code)),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ResidentPage(
      title: 'Invite a guest',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          Text(
            'Create a time-boxed code for a visitor. Share the code or its QR: the gate verifies it on arrival.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.lg),
          CasaTextField(
            label: 'Visitor name (optional)',
            controller: _name,
            textInputAction: TextInputAction.next,
          ),
          const SizedBox(height: CasaSpace.md),
          CasaTextField(
            label: 'Visitor phone (optional)',
            controller: _phone,
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: CasaSpace.lg),
          Text('Type of code', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          const SizedBox(height: CasaSpace.sm),
          _TypeSelector(value: _type, onChanged: (AccessCodeType t) => setState(() => _type = t)),
          const SizedBox(height: CasaSpace.lg),
          Text('Valid for', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          const SizedBox(height: CasaSpace.sm),
          _HoursSelector(value: _validHours, onChanged: (int h) => setState(() => _validHours = h)),
          if (_error != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Text(
              _error!,
              style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption),
            ),
          ],
          const SizedBox(height: CasaSpace.xl),
          CasaButton(
            label: 'Mint code',
            loading: _submitting,
            onPressed: _submitting ? null : _submit,
          ),
        ],
      ),
    );
  }
}

class _TypeSelector extends StatelessWidget {
  const _TypeSelector({required this.value, required this.onChanged});

  final AccessCodeType value;
  final ValueChanged<AccessCodeType> onChanged;

  @override
  Widget build(BuildContext context) {
    const List<AccessCodeType> options = <AccessCodeType>[
      AccessCodeType.single,
      AccessCodeType.multi,
      AccessCodeType.recurring,
    ];
    return Wrap(
      spacing: CasaSpace.sm,
      children: <Widget>[
        for (final AccessCodeType t in options)
          _Choice(
            label: accessTypeLabel(t),
            selected: t == value,
            onTap: () => onChanged(t),
          ),
      ],
    );
  }
}

class _HoursSelector extends StatelessWidget {
  const _HoursSelector({required this.value, required this.onChanged});

  final int value;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    const List<int> options = <int>[3, 6, 12, 24];
    return Wrap(
      spacing: CasaSpace.sm,
      children: <Widget>[
        for (final int h in options)
          _Choice(
            label: h == 24 ? '1 day' : '$h hours',
            selected: h == value,
            onTap: () => onChanged(h),
          ),
      ],
    );
  }
}

class _Choice extends StatelessWidget {
  const _Choice({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        decoration: BoxDecoration(
          color: selected ? CasaPalette.gold.withValues(alpha: 0.18) : colors.fill1,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: selected ? CasaPalette.gold : colors.hairline,
            width: 1,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: selected ? CasaPalette.goldSoft : colors.textSecondary,
            fontSize: CasaTextSizes.caption,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
          ),
        ),
      ),
    );
  }
}
