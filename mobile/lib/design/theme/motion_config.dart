// MotionConfig: the single reduce-motion flag every later screen reads
// (F1 deliverable, SYNTHESIS 1.5). Defaults to the OS preference
// (MediaQuery.disableAnimations / accessibleNavigation) and is overridable by
// an in-app toggle. Under reduce-motion, feature code collapses animations to
// opacity fades and suppresses loops, shimmer, drift and confetti.
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

/// The reduce-motion setting: follow OS, or an explicit on/off override.
enum MotionPreference { system, on, off }

@immutable
class MotionConfig {
  const MotionConfig({this.preference = MotionPreference.system, this.osReduceMotion = false});

  final MotionPreference preference;

  /// The OS accessibility signal, refreshed from MediaQuery.
  final bool osReduceMotion;

  /// The single flag every screen consults.
  bool get reduceMotion => switch (preference) {
        MotionPreference.on => true,
        MotionPreference.off => false,
        MotionPreference.system => osReduceMotion,
      };

  MotionConfig copyWith({MotionPreference? preference, bool? osReduceMotion}) => MotionConfig(
        preference: preference ?? this.preference,
        osReduceMotion: osReduceMotion ?? this.osReduceMotion,
      );
}

class MotionConfigNotifier extends Notifier<MotionConfig> {
  @override
  MotionConfig build() => const MotionConfig();

  /// Called from the widget tree when MediaQuery reports the OS setting.
  void syncOsPreference(bool osReduceMotion) {
    if (state.osReduceMotion != osReduceMotion) {
      state = state.copyWith(osReduceMotion: osReduceMotion);
    }
  }

  void setPreference(MotionPreference preference) {
    state = state.copyWith(preference: preference);
  }
}

/// The app-wide motion config. Read `.reduceMotion` off this to gate animations.
final motionConfigProvider =
    NotifierProvider<MotionConfigNotifier, MotionConfig>(MotionConfigNotifier.new);

/// Convenience selector: true when animations should be suppressed.
final reduceMotionProvider = Provider<bool>((ref) => ref.watch(motionConfigProvider).reduceMotion);

/// Mounts an invisible listener that pushes the OS reduce-motion signal into
/// [motionConfigProvider]. Wrap the app once, high in the tree.
class MotionOsSync extends ConsumerWidget {
  const MotionOsSync({required this.child, super.key});

  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final MediaQueryData mq = MediaQuery.of(context);
    final bool os = mq.disableAnimations || mq.accessibleNavigation;
    // Defer the state write until after this frame to avoid mutating a provider
    // during build.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(motionConfigProvider.notifier).syncOsPreference(os);
    });
    return child;
  }
}
