// Profile and preferences: the A / A+ / A++ text-scale control (SYNTHESIS 2.1),
// per-category notification preferences (quiet-by-default), a reduce-motion
// toggle, and sign out. All within the resident text-scale scope so the control
// previews itself live.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../../../design/design.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'notification_prefs.dart';
import 'text_scale.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String name = ref.watch(authControllerProvider).user?.name ?? 'Resident';
    final String email = ref.watch(authControllerProvider).user?.email ?? '';

    return ResidentPage(
      title: 'Profile',
      body: ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: <Widget>[
          GlassPanel(
            tier: GlassTier.tier2,
            textHeavy: true,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(name, style: Theme.of(context).textTheme.displaySmall),
                if (email.isNotEmpty) ...<Widget>[
                  const SizedBox(height: 2),
                  Text(email, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall)),
                ],
              ],
            ),
          ),
          const SizedBox(height: CasaSpace.xl),
          _SectionTitle('Text size'),
          const SizedBox(height: CasaSpace.sm),
          const _TextScaleControl(),
          const SizedBox(height: CasaSpace.xl),
          _SectionTitle('Motion'),
          const SizedBox(height: CasaSpace.sm),
          const _ReduceMotionControl(),
          const SizedBox(height: CasaSpace.xl),
          _SectionTitle('Notifications'),
          const SizedBox(height: CasaSpace.sm),
          const _NotificationPrefs(),
          const SizedBox(height: CasaSpace.xxl),
          CasaButton(
            label: 'Sign out',
            variant: CasaButtonVariant.destructive,
            icon: Icons.logout,
            onPressed: () => ref.read(authControllerProvider.notifier).logout(),
          ),
        ],
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: Alignment.centerLeft,
      child: Text(label, style: Theme.of(context).textTheme.titleLarge),
    );
  }
}

class _TextScaleControl extends ConsumerWidget {
  const _TextScaleControl();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ResidentTextScale current = ref.watch(residentTextScaleProvider);
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          for (final ResidentTextScale scale in ResidentTextScale.values)
            Expanded(
              child: GestureDetector(
                onTap: () => ref.read(residentTextScaleProvider.notifier).set(scale),
                child: Container(
                  margin: const EdgeInsets.symmetric(horizontal: 4),
                  padding: const EdgeInsets.symmetric(vertical: CasaSpace.md),
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: scale == current ? CasaPalette.gold.withValues(alpha: 0.18) : colors.fill1,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: scale == current ? CasaPalette.gold : colors.hairline,
                      width: 1,
                    ),
                  ),
                  child: Text(
                    scale.label,
                    style: TextStyle(
                      color: scale == current ? CasaPalette.goldSoft : colors.textSecondary,
                      fontWeight: FontWeight.w700,
                      fontSize: 14 + (scale.index * 4),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _ReduceMotionControl extends ConsumerWidget {
  const _ReduceMotionControl();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final MotionConfig config = ref.watch(motionConfigProvider);
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Reduce motion', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                Text(
                  'Calms animations across the app.',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ],
            ),
          ),
          Switch(
            value: config.reduceMotion,
            activeThumbColor: CasaPalette.gold,
            onChanged: (bool on) => ref
                .read(motionConfigProvider.notifier)
                .setPreference(on ? MotionPreference.on : MotionPreference.off),
          ),
        ],
      ),
    );
  }
}

class _NotificationPrefs extends ConsumerStatefulWidget {
  const _NotificationPrefs();

  @override
  ConsumerState<_NotificationPrefs> createState() => _NotificationPrefsState();
}

class _NotificationPrefsState extends ConsumerState<_NotificationPrefs> {
  NotificationPreferences? _local;
  bool _saving = false;

  Future<void> _toggle(String category, bool value) async {
    final NotificationPreferences base = _local!;
    final Map<String, bool> next = Map<String, bool>.from(base.categories)..[category] = value;
    setState(() {
      _local = base.copyWith(categories: next);
      _saving = true;
    });
    try {
      final NotificationPreferences saved =
          await ref.read(notificationPrefsRepositoryProvider).update(_local!);
      if (mounted) setState(() => _local = saved);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _local = base);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final AsyncValue<NotificationPreferences> prefs = ref.watch(notificationPrefsProvider);

    return prefs.when(
      loading: () => const SkeletonLines(lines: 4),
      error: (Object e, _) => ResidentErrorState(
        code: e is ApiException ? e.code : ApiErrorCode.unknown,
        onRetry: () => ref.invalidate(notificationPrefsProvider),
      ),
      data: (NotificationPreferences data) {
        _local ??= data;
        final NotificationPreferences current = _local!;
        return GlassPanel(
          tier: GlassTier.tier1,
          child: Column(
            children: <Widget>[
              for (final String category in notificationCategories)
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        notificationCategoryLabel(category),
                        style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall),
                      ),
                    ),
                    Switch(
                      value: current.enabled(category),
                      activeThumbColor: CasaPalette.gold,
                      onChanged: _saving ? null : (bool v) => _toggle(category, v),
                    ),
                  ],
                ),
              const SizedBox(height: CasaSpace.xs),
              Text(
                'Quiet by default: we only alert you about things that need you.',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
              ),
            ],
          ),
        );
      },
    );
  }
}
