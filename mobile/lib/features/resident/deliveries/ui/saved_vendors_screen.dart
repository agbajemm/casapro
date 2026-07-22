// Saved vendors (deliveries.md 2.1, NO-TENANT owner-only): the resident's
// recurring couriers with a default drop preference, so the daily dispatch rider
// is one tap to expect. Create, edit, delete.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../api/api_error.dart';
import '../../../../design/design.dart';
import '../../common/resident_page.dart';
import '../../common/state_views.dart';
import '../deliveries_controller.dart';
import '../delivery_models.dart';
import '../vendor_models.dart';

class SavedVendorsScreen extends ConsumerStatefulWidget {
  const SavedVendorsScreen({super.key});

  @override
  ConsumerState<SavedVendorsScreen> createState() => _SavedVendorsScreenState();
}

class _SavedVendorsScreenState extends ConsumerState<SavedVendorsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(savedVendorsControllerProvider.notifier).load();
    });
  }

  Future<void> _edit({SavedVendor? existing}) async {
    final _VendorDraft? draft = await showModalBottomSheet<_VendorDraft>(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _VendorFormSheet(existing: existing),
    );
    if (draft == null) return;
    try {
      final SavedVendorsController ctrl = ref.read(savedVendorsControllerProvider.notifier);
      if (existing == null) {
        await ctrl.create(draft.label, draft.preference);
      } else {
        await ctrl.update(existing.id, label: draft.label, preference: draft.preference);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(_message(e)), backgroundColor: CasaPalette.coral),
      );
    }
  }

  Future<void> _delete(SavedVendor v) async {
    try {
      await ref.read(savedVendorsControllerProvider.notifier).remove(v.id);
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(_message(e)), backgroundColor: CasaPalette.coral),
      );
    }
  }

  String _message(ApiException e) =>
      e.isOffline ? 'You are offline. Try again when you reconnect.' : 'That did not work. Please try again.';

  @override
  Widget build(BuildContext context) {
    final SavedVendorsState state = ref.watch(savedVendorsControllerProvider);
    return ResidentPage(
      title: 'Saved vendors',
      floatingAction: FloatingActionButton.extended(
        onPressed: () => _edit(),
        backgroundColor: CasaPalette.gold,
        foregroundColor: CasaPalette.ink,
        icon: const Icon(Icons.add),
        label: const Text('Add vendor'),
      ),
      body: _body(state),
    );
  }

  Widget _body(SavedVendorsState state) {
    if (state.loading && state.vendors.isEmpty) return const ResidentListSkeleton();
    if (state.error != null && state.vendors.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(savedVendorsControllerProvider.notifier).load(),
      );
    }
    if (state.isEmpty) {
      return ResidentMessageState(
        icon: Icons.bookmark_border,
        title: 'No saved vendors',
        message: 'Save a courier you use often, like your daily dispatch rider, to expect them faster.',
        actionLabel: 'Add vendor',
        onAction: () => _edit(),
      );
    }
    return ListView(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, 96),
      children: <Widget>[
        for (final SavedVendor v in state.vendors) ...<Widget>[
          _VendorRow(vendor: v, onEdit: () => _edit(existing: v), onDelete: () => _delete(v)),
          const SizedBox(height: CasaSpace.md),
        ],
      ],
    );
  }
}

class _VendorRow extends StatelessWidget {
  const _VendorRow({required this.vendor, required this.onEdit, required this.onDelete});

  final SavedVendor vendor;
  final VoidCallback onEdit;
  final VoidCallback onDelete;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onEdit,
      child: Row(
        children: <Widget>[
          const Icon(Icons.local_shipping_outlined, color: CasaPalette.goldSoft),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(vendor.label,
                    style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                Text(dropPreferenceLabel(vendor.defaultPreference),
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
              ],
            ),
          ),
          IconButton(
            icon: Icon(Icons.delete_outline, color: colors.textSecondary),
            tooltip: 'Delete',
            onPressed: onDelete,
          ),
        ],
      ),
    );
  }
}

class _VendorDraft {
  const _VendorDraft(this.label, this.preference);

  final String label;
  final DropPreference preference;
}

class _VendorFormSheet extends StatefulWidget {
  const _VendorFormSheet({this.existing});

  final SavedVendor? existing;

  @override
  State<_VendorFormSheet> createState() => _VendorFormSheetState();
}

class _VendorFormSheetState extends State<_VendorFormSheet> {
  late final TextEditingController _label =
      TextEditingController(text: widget.existing?.label ?? '');
  late DropPreference _preference = widget.existing?.defaultPreference ?? DropPreference.callMe;
  String? _error;

  @override
  void dispose() {
    _label.dispose();
    super.dispose();
  }

  void _save() {
    final String label = _label.text.trim();
    if (label.isEmpty) {
      setState(() => _error = 'Give the vendor a name.');
      return;
    }
    Navigator.of(context).pop(_VendorDraft(label, _preference));
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(
          left: CasaSpace.lg,
          right: CasaSpace.lg,
          top: CasaSpace.lg,
          bottom: MediaQuery.of(context).viewInsets.bottom + CasaSpace.lg,
        ),
        child: GlassPanel(
          tier: GlassTier.tier3,
          textHeavy: true,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(widget.existing == null ? 'Add a vendor' : 'Edit vendor',
                  style: Theme.of(context).textTheme.headlineMedium),
              const SizedBox(height: CasaSpace.lg),
              CasaTextField(
                label: 'Vendor or courier',
                controller: _label,
                hintText: 'Daily dispatch rider',
                autofocus: true,
              ),
              const SizedBox(height: CasaSpace.lg),
              Text('Default drop preference', style: Theme.of(context).textTheme.titleSmall),
              const SizedBox(height: CasaSpace.sm),
              Wrap(
                spacing: CasaSpace.sm,
                runSpacing: CasaSpace.sm,
                children: <Widget>[
                  for (final DropPreference p in DropPreference.values)
                    GestureDetector(
                      onTap: () => setState(() => _preference = p),
                      child: DecoratedBox(
                        decoration: BoxDecoration(
                          color: _preference == p ? CasaPalette.jade.withValues(alpha: 0.14) : colors.fill1,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(
                            color: _preference == p ? CasaPalette.jade : colors.hairline,
                          ),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                          child: Text(
                            dropPreferenceLabel(p),
                            style: TextStyle(
                              color: _preference == p ? CasaPalette.jade : colors.textPrimary,
                              fontSize: CasaTextSizes.bodySmall,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              if (_error != null) ...<Widget>[
                const SizedBox(height: CasaSpace.md),
                Text(_error!, style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.bodySmall)),
              ],
              const SizedBox(height: CasaSpace.xl),
              CasaButton(label: widget.existing == null ? 'Save vendor' : 'Save changes', onPressed: _save),
              const SizedBox(height: CasaSpace.sm),
              CasaButton(
                label: 'Cancel',
                variant: CasaButtonVariant.ghost,
                onPressed: () => Navigator.of(context).pop(),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
