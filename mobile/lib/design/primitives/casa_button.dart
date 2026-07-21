// CasaButton: gold primary with a restrained sheen, jade positive, coral
// destructive, glass ghost (F1 primitive spec). One primary action per screen
// (SYNTHESIS 2.4) is a usage rule, not enforced here.
import 'package:flutter/material.dart';

import '../tokens/colors.dart';
import '../tokens/elevation.dart';
import '../tokens/motion.dart';
import '../tokens/typography.dart';
import '../theme/casa_theme.dart';

enum CasaButtonVariant {
  /// Gold fill, ink label. The single primary action.
  primary,

  /// Jade fill, ink label. Positive/confirming actions.
  positive,

  /// Coral fill, porcelain label. Destructive actions (coral as fill, never as
  /// text on glass, so this is compliant).
  destructive,

  /// Translucent glass ghost, porcelain label. Secondary actions.
  ghost,
}

class CasaButton extends StatelessWidget {
  const CasaButton({
    required this.label,
    required this.onPressed,
    this.variant = CasaButtonVariant.primary,
    this.icon,
    this.loading = false,
    this.expand = true,
    super.key,
  });

  final String label;
  final VoidCallback? onPressed;
  final CasaButtonVariant variant;
  final IconData? icon;
  final bool loading;

  /// Whether the button stretches to fill its parent width.
  final bool expand;

  bool get _enabled => onPressed != null && !loading;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final _ButtonSkin skin = _skinFor(variant, colors);

    final Widget labelWidget = Text(
      label,
      style: TextStyle(
        fontFamily: CasaFonts.sans,
        fontSize: CasaTextSizes.bodySmall,
        fontWeight: FontWeight.w600,
        color: skin.foreground,
        height: 1.0,
      ),
    );

    Widget content = loading
        ? SizedBox(
            height: 20,
            width: 20,
            child: CircularProgressIndicator(strokeWidth: 2, color: skin.foreground),
          )
        : (icon == null
            ? labelWidget
            : Row(
                mainAxisSize: MainAxisSize.min,
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Icon(icon, size: 18, color: skin.foreground),
                  const SizedBox(width: 8),
                  labelWidget,
                ],
              ));

    Widget button = AnimatedOpacity(
      duration: CasaDurations.fast,
      curve: CasaCurves.easeStandard,
      opacity: _enabled ? 1.0 : 0.5,
      child: DecoratedBox(
        decoration: BoxDecoration(
          gradient: skin.gradient,
          color: skin.gradient == null ? skin.background : null,
          borderRadius: BorderRadius.circular(14),
          border: skin.border,
          boxShadow: _enabled && skin.elevated ? CasaShadows.tier1(colors) : const <BoxShadow>[],
        ),
        child: Material(
          type: MaterialType.transparency,
          child: InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: _enabled ? onPressed : null,
            child: Container(
              constraints: const BoxConstraints(minHeight: 52),
              alignment: Alignment.center,
              padding: const EdgeInsets.symmetric(horizontal: CasaSpace.xl, vertical: CasaSpace.md),
              child: content,
            ),
          ),
        ),
      ),
    );

    if (expand) button = SizedBox(width: double.infinity, child: button);
    return button;
  }

  _ButtonSkin _skinFor(CasaButtonVariant variant, CasaColors colors) {
    switch (variant) {
      case CasaButtonVariant.primary:
        // Gold with a restrained top sheen (gold-soft -> gold).
        return _ButtonSkin(
          gradient: const LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: <Color>[CasaPalette.goldSoft, CasaPalette.gold],
            stops: <double>[0.0, 0.55],
          ),
          background: CasaPalette.gold,
          foreground: CasaPalette.ink,
          elevated: true,
        );
      case CasaButtonVariant.positive:
        return const _ButtonSkin(
          background: CasaPalette.jade,
          foreground: CasaPalette.ink,
          elevated: true,
        );
      case CasaButtonVariant.destructive:
        return const _ButtonSkin(
          background: CasaPalette.coral,
          foreground: CasaPalette.porcelain,
          elevated: true,
        );
      case CasaButtonVariant.ghost:
        return _ButtonSkin(
          background: colors.fill1,
          foreground: colors.textPrimary,
          border: Border.all(color: colors.hairline, width: 1),
          elevated: false,
        );
    }
  }
}

class _ButtonSkin {
  const _ButtonSkin({
    required this.background,
    required this.foreground,
    this.gradient,
    this.border,
    this.elevated = false,
  });

  final Color background;
  final Color foreground;
  final Gradient? gradient;
  final BoxBorder? border;
  final bool elevated;
}
