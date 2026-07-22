// Expect a delivery (ADDENDUM_C C2, deliveries.md 3.1): vendor (free text or a
// saved vendor), optional window, drop preference (leave at gate / call me / hand
// to a named household member from the occupancy list), optional courier phone,
// and a food/perishable flag. Minting returns the delivery code on the
// DeliveryCodeScreen with the share sheet. Entry is never automatic: the code is
// a valid-code-only credential, not an entry grant (deliveries.md 1.1).
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../api/api_error.dart';
import '../../../../design/design.dart';
import '../../common/formatting.dart';
import '../../common/resident_page.dart';
import '../deliveries_controller.dart';
import '../delivery_models.dart';
import '../vendor_models.dart';
import 'delivery_code_screen.dart';

class ExpectDeliveryScreen extends ConsumerStatefulWidget {
  const ExpectDeliveryScreen({super.key});

  @override
  ConsumerState<ExpectDeliveryScreen> createState() => _ExpectDeliveryScreenState();
}

class _ExpectDeliveryScreenState extends ConsumerState<ExpectDeliveryScreen> {
  final TextEditingController _vendor = TextEditingController();
  final TextEditingController _description = TextEditingController();
  final TextEditingController _phone = TextEditingController();

  DropPreference _preference = DropPreference.callMe;
  bool _perishable = false;
  int? _savedVendorId;
  int? _namedOccupancyId;
  DateTime? _from;
  DateTime? _to;

  bool _submitting = false;
  String? _formError;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(savedVendorsControllerProvider.notifier).load();
    });
  }

  @override
  void dispose() {
    _vendor.dispose();
    _description.dispose();
    _phone.dispose();
    super.dispose();
  }

  ResidentOccupancy? _primaryOccupancy() {
    final List<ResidentOccupancy> occ =
        ref.read(residentOccupanciesProvider).asData?.value ?? const <ResidentOccupancy>[];
    if (occ.isEmpty) return null;
    // Prefer an occupancy that resolves a unit id.
    return occ.firstWhere((ResidentOccupancy o) => o.unitId != null, orElse: () => occ.first);
  }

  Future<void> _pickWindow() async {
    final DateTime now = DateTime.now();
    final DateTime? day = await showDatePicker(
      context: context,
      initialDate: now,
      firstDate: now,
      lastDate: now.add(const Duration(days: 14)),
    );
    if (day == null || !mounted) return;
    final TimeOfDay? fromT =
        await showTimePicker(context: context, initialTime: TimeOfDay.fromDateTime(now));
    if (fromT == null || !mounted) return;
    final TimeOfDay? toT = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(now.add(const Duration(hours: 2))),
    );
    if (toT == null) return;
    setState(() {
      _from = DateTime(day.year, day.month, day.day, fromT.hour, fromT.minute);
      _to = DateTime(day.year, day.month, day.day, toT.hour, toT.minute);
    });
  }

  Future<void> _submit() async {
    final ResidentOccupancy? occ = _primaryOccupancy();
    final int? unitId = occ?.unitId;
    if (unitId == null) {
      setState(() => _formError = 'We could not find your unit. Try again in a moment.');
      return;
    }
    final String vendor = _vendor.text.trim();
    if (vendor.isEmpty) {
      setState(() => _formError = 'Add a vendor or courier name.');
      return;
    }
    if (_preference == DropPreference.handToStaff && _namedOccupancyId == null) {
      setState(() => _formError = 'Choose which household member should receive it.');
      return;
    }

    setState(() {
      _submitting = true;
      _formError = null;
    });
    try {
      final Delivery delivery = await ref.read(deliveriesControllerProvider.notifier).expect(
            unitId: unitId,
            vendor: vendor,
            preference: _preference,
            description: _description.text.trim(),
            courierPhone: _phone.text.trim(),
            window: (_from != null || _to != null) ? DeliveryWindow(from: _from, to: _to) : null,
            perishable: _perishable,
            savedVendorId: _savedVendorId,
            namedOccupancyId: _namedOccupancyId,
          );
      if (!mounted) return;
      // A medium-impact haptic marks the mint (matches the code-mint signature).
      await HapticFeedback.mediumImpact();
      if (!mounted) return;
      await Navigator.of(context).pushReplacement<void, void>(
        MaterialPageRoute<void>(builder: (_) => DeliveryCodeScreen(delivery: delivery)),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _formError = _messageFor(e);
      });
    }
  }

  String _messageFor(ApiException e) {
    switch (e.code) {
      case ApiErrorCode.offline:
        return 'You are offline. We will not mint a code until you reconnect.';
      case ApiErrorCode.validationFailed:
        return e.fields.values.isNotEmpty ? e.fields.values.first : 'Please check the details and try again.';
      case ApiErrorCode.throttled:
        return 'Too many tries in a row. Give it a few seconds.';
      default:
        return 'We could not create this just now. Please try again.';
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final SavedVendorsState vendors = ref.watch(savedVendorsControllerProvider);
    final ResidentOccupancy? occ = ref.watch(residentOccupanciesProvider.select(
      (AsyncValue<List<ResidentOccupancy>> v) {
        final List<ResidentOccupancy> list = v.asData?.value ?? const <ResidentOccupancy>[];
        for (final ResidentOccupancy o in list) {
          if (o.unitId != null) return o;
        }
        return list.firstOrNull;
      },
    ));

    return ResidentPage(
      title: 'Expect a delivery',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          if (occ?.unitLabel != null)
            Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.md),
              child: Text(
                'For ${occ!.unitLabel}',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
            ),
          CasaTextField(
            label: 'Vendor or courier',
            controller: _vendor,
            hintText: 'Chowdeck, GIG, dispatch rider',
            textInputAction: TextInputAction.next,
          ),
          if (vendors.vendors.isNotEmpty) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            _SavedVendorChips(
              vendors: vendors.vendors,
              selectedId: _savedVendorId,
              onSelected: (SavedVendor v) {
                setState(() {
                  if (_savedVendorId == v.id) {
                    _savedVendorId = null;
                  } else {
                    _savedVendorId = v.id;
                    _vendor.text = v.label;
                    _preference = v.defaultPreference;
                  }
                });
              },
            ),
          ],
          const SizedBox(height: CasaSpace.lg),
          CasaTextField(
            label: 'What is coming (optional)',
            controller: _description,
            hintText: 'Groceries, documents, food',
            textInputAction: TextInputAction.next,
          ),
          const SizedBox(height: CasaSpace.lg),
          Text('Drop preference', style: Theme.of(context).textTheme.titleSmall),
          const SizedBox(height: CasaSpace.sm),
          _PreferenceSelector(
            value: _preference,
            onChanged: (DropPreference p) => setState(() {
              _preference = p;
              if (p != DropPreference.handToStaff) _namedOccupancyId = null;
            }),
          ),
          if (_preference == DropPreference.handToStaff) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            _HouseholdPicker(
              occupancyId: occ?.id,
              selectedId: _namedOccupancyId,
              onSelected: (int? id) => setState(() => _namedOccupancyId = id),
            ),
          ],
          const SizedBox(height: CasaSpace.lg),
          _WindowRow(from: _from, to: _to, onPick: _pickWindow, onClear: () => setState(() {
                _from = null;
                _to = null;
              })),
          const SizedBox(height: CasaSpace.lg),
          CasaTextField(
            label: 'Courier phone (optional)',
            controller: _phone,
            hintText: '+234...',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: CasaSpace.md),
          _PerishableToggle(
            value: _perishable,
            onChanged: (bool v) => setState(() => _perishable = v),
          ),
          if (_formError != null) ...<Widget>[
            const SizedBox(height: CasaSpace.lg),
            Text(
              _formError!,
              style: const TextStyle(color: CasaPalette.coral, fontSize: CasaTextSizes.bodySmall),
            ),
          ],
          const SizedBox(height: CasaSpace.xl),
          CasaButton(
            label: 'Get delivery code',
            icon: Icons.qr_code_2,
            loading: _submitting,
            onPressed: _submitting ? null : _submit,
          ),
          const SizedBox(height: CasaSpace.sm),
          Text(
            'A short single-use code is minted for the gate. It is not an entry pass: '
            'you still approve entry when the courier arrives.',
            textAlign: TextAlign.center,
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
        ],
      ),
    );
  }
}

class _SavedVendorChips extends StatelessWidget {
  const _SavedVendorChips({required this.vendors, required this.selectedId, required this.onSelected});

  final List<SavedVendor> vendors;
  final int? selectedId;
  final ValueChanged<SavedVendor> onSelected;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Wrap(
      spacing: CasaSpace.sm,
      runSpacing: CasaSpace.sm,
      children: <Widget>[
        for (final SavedVendor v in vendors)
          GestureDetector(
            onTap: () => onSelected(v),
            child: DecoratedBox(
              decoration: BoxDecoration(
                color: selectedId == v.id ? CasaPalette.gold.withValues(alpha: 0.16) : colors.fill1,
                borderRadius: BorderRadius.circular(999),
                border: Border.all(
                  color: selectedId == v.id ? CasaPalette.gold : colors.hairline,
                  width: 1,
                ),
              ),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                child: Text(
                  v.label,
                  style: TextStyle(
                    color: selectedId == v.id ? CasaPalette.goldSoft : colors.textPrimary,
                    fontSize: CasaTextSizes.bodySmall,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class _PreferenceSelector extends StatelessWidget {
  const _PreferenceSelector({required this.value, required this.onChanged});

  final DropPreference value;
  final ValueChanged<DropPreference> onChanged;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Column(
      children: <Widget>[
        for (final DropPreference p in DropPreference.values)
          Padding(
            padding: const EdgeInsets.only(bottom: CasaSpace.sm),
            child: GestureDetector(
              onTap: () => onChanged(p),
              child: DecoratedBox(
                decoration: BoxDecoration(
                  color: value == p ? CasaPalette.jade.withValues(alpha: 0.14) : colors.fill1,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: value == p ? CasaPalette.jade : colors.hairline,
                    width: value == p ? 2 : 1,
                  ),
                ),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: CasaSpace.lg, vertical: CasaSpace.md),
                  child: Row(
                    children: <Widget>[
                      Icon(
                        value == p ? Icons.radio_button_checked : Icons.radio_button_unchecked,
                        color: value == p ? CasaPalette.jade : colors.textSecondary,
                        size: 20,
                      ),
                      const SizedBox(width: CasaSpace.md),
                      Text(
                        dropPreferenceLabel(p),
                        style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class _HouseholdPicker extends ConsumerWidget {
  const _HouseholdPicker({required this.occupancyId, required this.selectedId, required this.onSelected});

  final int? occupancyId;
  final int? selectedId;
  final ValueChanged<int?> onSelected;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    if (occupancyId == null) {
      return Text(
        'We could not load your household yet.',
        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
      );
    }
    final AsyncValue<List<HouseholdMember>> members = ref.watch(householdMembersProvider(occupancyId!));
    return members.when(
      loading: () => const Padding(
        padding: EdgeInsets.symmetric(vertical: CasaSpace.sm),
        child: Skeleton(height: 48, radius: 14),
      ),
      error: (_, _) => Text(
        'We could not load your household members.',
        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
      ),
      data: (List<HouseholdMember> list) {
        if (list.isEmpty) {
          return Text(
            'No household members registered yet. Ask management to add one, or pick another option.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          );
        }
        return Column(
          children: <Widget>[
            for (final HouseholdMember m in list)
              Padding(
                padding: const EdgeInsets.only(bottom: CasaSpace.sm),
                child: GestureDetector(
                  onTap: () => onSelected(selectedId == m.occupancyId ? null : m.occupancyId),
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      color: selectedId == m.occupancyId
                          ? CasaPalette.gold.withValues(alpha: 0.14)
                          : colors.fill1,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: selectedId == m.occupancyId ? CasaPalette.gold : colors.hairline,
                      ),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.lg, vertical: CasaSpace.md),
                      child: Row(
                        children: <Widget>[
                          Icon(
                            selectedId == m.occupancyId ? Icons.check_circle : Icons.person_outline,
                            color: selectedId == m.occupancyId ? CasaPalette.goldSoft : colors.textSecondary,
                            size: 20,
                          ),
                          const SizedBox(width: CasaSpace.md),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: <Widget>[
                                Text(m.name,
                                    style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                                Text(m.roleLabel,
                                    style: TextStyle(
                                        color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}

class _WindowRow extends StatelessWidget {
  const _WindowRow({required this.from, required this.to, required this.onPick, required this.onClear});

  final DateTime? from;
  final DateTime? to;
  final VoidCallback onPick;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool set = from != null || to != null;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onPick,
      child: Row(
        children: <Widget>[
          Icon(Icons.schedule, color: colors.textSecondary, size: 20),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Text(
              set
                  ? 'Expected ${formatLocalDateTime(from?.toUtc())} to ${formatLocalTime(to?.toUtc())}'
                  : 'Add an expected window (optional)',
              style: TextStyle(color: set ? colors.textPrimary : colors.textSecondary),
            ),
          ),
          if (set)
            IconButton(
              icon: Icon(Icons.close, size: 18, color: colors.textSecondary),
              onPressed: onClear,
            ),
        ],
      ),
    );
  }
}

class _PerishableToggle extends StatelessWidget {
  const _PerishableToggle({required this.value, required this.onChanged});

  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          const Icon(Icons.local_fire_department, color: CasaPalette.amber, size: 20),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Food or perishable',
                    style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                Text('Prioritized at the gate, alerts you right away',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
              ],
            ),
          ),
          Switch(
            value: value,
            activeThumbColor: CasaPalette.amber,
            onChanged: onChanged,
          ),
        ],
      ),
    );
  }
}
