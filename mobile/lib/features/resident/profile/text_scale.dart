// The in-app A / A+ / A++ resident text-scale control (SYNTHESIS 2.1), layered
// OVER the OS text scaling rather than replacing it. The choice lives in a
// provider; [ResidentTextScaleScope] applies it to a subtree by multiplying the
// inherited MediaQuery text scaler.
//
// Persistence note (docs/qa/REQUESTS.md): saving the choice across launches needs
// a small write in the core secure store / app root (out of F2's owned paths);
// today the choice holds for the session. The scope is applied to every resident
// surface (the tab frames and every pushed ResidentPage), so it is honoured
// app-wide within the resident experience.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';

enum ResidentTextScale { a, aPlus, aPlusPlus }

extension ResidentTextScaleX on ResidentTextScale {
  double get factor {
    switch (this) {
      case ResidentTextScale.a:
        return CasaTextSizes.scaleA;
      case ResidentTextScale.aPlus:
        return CasaTextSizes.scaleAPlus;
      case ResidentTextScale.aPlusPlus:
        return CasaTextSizes.scaleAPlusPlus;
    }
  }

  String get label {
    switch (this) {
      case ResidentTextScale.a:
        return 'A';
      case ResidentTextScale.aPlus:
        return 'A+';
      case ResidentTextScale.aPlusPlus:
        return 'A++';
    }
  }
}

final residentTextScaleProvider =
    NotifierProvider<ResidentTextScaleNotifier, ResidentTextScale>(ResidentTextScaleNotifier.new);

class ResidentTextScaleNotifier extends Notifier<ResidentTextScale> {
  @override
  ResidentTextScale build() => ResidentTextScale.a;

  void set(ResidentTextScale scale) => state = scale;
}

/// Wraps [child] so the resident text-scale factor multiplies the OS scaler.
class ResidentTextScaleScope extends ConsumerWidget {
  const ResidentTextScaleScope({required this.child, super.key});

  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ResidentTextScale scale = ref.watch(residentTextScaleProvider);
    final MediaQueryData mq = MediaQuery.of(context);
    // Layer over the OS scaler: read its effective factor and multiply.
    final double osFactor = mq.textScaler.scale(1.0);
    final double combined = (osFactor * scale.factor).clamp(0.85, 2.0);
    return MediaQuery(
      data: mq.copyWith(textScaler: TextScaler.linear(combined)),
      child: child,
    );
  }
}
