// Create a maintenance ticket. One primary action (Submit). Photos attach via
// the two-step upload (upload_token[]), but device photo CAPTURE needs an
// image_picker plugin absent from the F1 package set, so the attach affordance
// degrades honestly (docs/qa/REQUESTS.md); text tickets work fully today.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/resident_page.dart';
import 'ticket_models.dart';
import 'tickets_controller.dart';

class CreateTicketScreen extends ConsumerStatefulWidget {
  const CreateTicketScreen({super.key});

  @override
  ConsumerState<CreateTicketScreen> createState() => _CreateTicketScreenState();
}

class _CreateTicketScreenState extends ConsumerState<CreateTicketScreen> {
  final TextEditingController _title = TextEditingController();
  final TextEditingController _description = TextEditingController();
  String _category = 'plumbing';
  String _priority = 'normal';
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    super.dispose();
  }

  bool get _valid => _title.text.trim().isNotEmpty && _description.text.trim().isNotEmpty;

  Future<void> _submit() async {
    if (!_valid) {
      setState(() => _error = 'Add a short title and a description so the team can help.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ref.read(ticketsControllerProvider.notifier).create(
            category: _category,
            priority: _priority,
            title: _title.text.trim(),
            description: _description.text.trim(),
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Ticket sent. We will keep you posted.')),
      );
      Navigator.of(context).pop();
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
      title: 'Report an issue',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          Text('What is going on?', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          const SizedBox(height: CasaSpace.sm),
          _Chips(
            options: ticketCategories,
            label: ticketCategoryLabel,
            value: _category,
            onChanged: (String v) => setState(() => _category = v),
          ),
          const SizedBox(height: CasaSpace.lg),
          CasaTextField(
            label: 'Title',
            controller: _title,
            hintText: 'Burst pipe in the kitchen',
            textInputAction: TextInputAction.next,
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: CasaSpace.md),
          CasaTextField(
            label: 'Describe the issue',
            controller: _description,
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: CasaSpace.lg),
          Text('How urgent?', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          const SizedBox(height: CasaSpace.sm),
          _Chips(
            options: ticketPriorities,
            label: (String p) => p == 'normal' ? 'Normal' : (p == 'high' ? 'Urgent' : 'Low'),
            value: _priority,
            onChanged: (String v) => setState(() => _priority = v),
          ),
          const SizedBox(height: CasaSpace.lg),
          _PhotoAttachStub(),
          if (_error != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Text(_error!, style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.caption)),
          ],
          const SizedBox(height: CasaSpace.xl),
          CasaButton(
            label: 'Submit',
            loading: _submitting,
            onPressed: _submitting || !_valid ? null : _submit,
          ),
        ],
      ),
    );
  }
}

class _Chips extends StatelessWidget {
  const _Chips({required this.options, required this.label, required this.value, required this.onChanged});

  final List<String> options;
  final String Function(String) label;
  final String value;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Wrap(
      spacing: CasaSpace.sm,
      runSpacing: CasaSpace.sm,
      children: <Widget>[
        for (final String o in options)
          GestureDetector(
            onTap: () => onChanged(o),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
              decoration: BoxDecoration(
                color: o == value ? CasaPalette.gold.withValues(alpha: 0.18) : colors.fill1,
                borderRadius: BorderRadius.circular(999),
                border: Border.all(color: o == value ? CasaPalette.gold : colors.hairline, width: 1),
              ),
              child: Text(
                label(o),
                style: TextStyle(
                  color: o == value ? CasaPalette.goldSoft : colors.textSecondary,
                  fontSize: CasaTextSizes.caption,
                  fontWeight: o == value ? FontWeight.w700 : FontWeight.w500,
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// Honest degraded photo-attach. Enabled once the camera update (image_picker)
/// lands; today it explains itself rather than pretending to work.
class _PhotoAttachStub extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: () => ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Photo attach arrives with the camera update.')),
      ),
      child: Row(
        children: <Widget>[
          Icon(Icons.add_a_photo_outlined, color: colors.textSecondary, size: 20),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Text(
              'Add photos (arriving with the camera update)',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
            ),
          ),
        ],
      ),
    );
  }
}
