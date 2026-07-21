// CodeMintDisplay: the signature gate-code mint animation (SYNTHESIS 2.3 R2):
// the digits land one by one with a 90ms stagger and a jade glow, over roughly
// 700ms. Under reduce motion the full code appears at once (no stagger, no
// glow). A medium-impact haptic fires on mint at the call site.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../design/design.dart';

class CodeMintDisplay extends ConsumerStatefulWidget {
  const CodeMintDisplay({required this.code, this.onCompleted, super.key});

  final String code;
  final VoidCallback? onCompleted;

  @override
  ConsumerState<CodeMintDisplay> createState() => _CodeMintDisplayState();
}

class _CodeMintDisplayState extends ConsumerState<CodeMintDisplay>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  // 90ms stagger between digits over a ~700ms total (SYNTHESIS 2.3).
  static const Duration _stagger = Duration(milliseconds: 90);

  @override
  void initState() {
    super.initState();
    final int digits = widget.code.length;
    final Duration total = _stagger * digits + CasaDurations.moderate;
    _controller = AnimationController(vsync: this, duration: total)
      ..addStatusListener((AnimationStatus s) {
        if (s == AnimationStatus.completed) widget.onCompleted?.call();
      });
    WidgetsBinding.instance.addPostFrameCallback((_) => _play());
  }

  void _play() {
    if (!mounted) return;
    if (ref.read(reduceMotionProvider)) {
      _controller.value = 1.0;
      widget.onCompleted?.call();
    } else {
      _controller.forward(from: 0);
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bool reduce = ref.watch(reduceMotionProvider);
    final List<String> chars = widget.code.split('');
    final Duration total = _controller.duration ?? CasaDurations.signature;

    return AnimatedBuilder(
      animation: _controller,
      builder: (BuildContext context, _) {
        return Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: <Widget>[
            for (int i = 0; i < chars.length; i++) ...<Widget>[
              _Digit(
                char: chars[i],
                progress: reduce ? 1.0 : _digitProgress(i, chars.length, total),
              ),
              if (i != chars.length - 1) const SizedBox(width: CasaSpace.sm),
            ],
          ],
        );
      },
    );
  }

  double _digitProgress(int index, int count, Duration total) {
    final double start = (_stagger * index).inMilliseconds / total.inMilliseconds;
    final double window = CasaDurations.moderate.inMilliseconds / total.inMilliseconds;
    final double raw = ((_controller.value - start) / window).clamp(0.0, 1.0);
    return CasaCurves.easeEnter.transform(raw);
  }
}

class _Digit extends StatelessWidget {
  const _Digit({required this.char, required this.progress});

  final String char;
  final double progress;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final double glow = (1 - progress).clamp(0.0, 1.0);
    return Opacity(
      opacity: progress,
      child: Transform.translate(
        offset: Offset(0, 8 * (1 - progress)),
        child: Container(
          width: 44,
          height: 60,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: colors.fill2,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: CasaPalette.jade.withValues(alpha: 0.35 + 0.4 * glow),
              width: 1,
            ),
            boxShadow: glow > 0.05
                ? <BoxShadow>[
                    BoxShadow(
                      color: CasaPalette.jade.withValues(alpha: 0.5 * glow),
                      blurRadius: 16 * glow,
                    ),
                  ]
                : const <BoxShadow>[],
          ),
          child: Text(
            char,
            style: const TextStyle(
              fontFamily: CasaFonts.mono,
              fontSize: 30,
              fontWeight: FontWeight.w600,
              color: CasaPalette.porcelain,
            ),
          ),
        ),
      ),
    );
  }
}
