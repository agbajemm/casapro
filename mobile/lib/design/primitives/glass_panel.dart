// GlassPanel: the load-bearing surface primitive (R1 Section 3, SYNTHESIS 2.2).
//
// Rules encoded here so misuse is not expressible:
//   - tier enum picks fill/blur(sigma)/radius/shadow; no raw sigma leaks out;
//   - the ambient field is pre-blurred and painted once, so by default a panel
//     is a translucent fill (ImageFiltered path), NOT a per-frame BackdropFilter;
//     pass `liveBlur: true` only for unavoidable live blur over moving content,
//     which wraps a BackdropFilter in a RepaintBoundary;
//   - reduce-transparency swaps to a near-opaque solid;
//   - tier 2/3 paint the inset top specular rim;
//   - text-heavy tier 2/3 auto-apply the black 0 -> 22% text scrim (textHeavy);
//   - nesting is banned: a GlassPanel inside a GlassPanel drops blur and becomes
//     a flat inset fill (enforced via an InheritedWidget marker).
import 'dart:ui' as ui;

import 'package:flutter/material.dart';

import '../tokens/colors.dart';
import '../tokens/elevation.dart';
import '../tokens/glass.dart';
import '../theme/casa_theme.dart';

/// Marks that we are already inside a GlassPanel, so descendants drop blur.
class _GlassScope extends InheritedWidget {
  const _GlassScope({required super.child});

  static bool of(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<_GlassScope>() != null;

  @override
  bool updateShouldNotify(_GlassScope oldWidget) => false;
}

class GlassPanel extends StatelessWidget {
  const GlassPanel({
    required this.child,
    this.tier = GlassTier.tier1,
    this.padding = const EdgeInsets.all(CasaSpace.lg),
    this.liveBlur = false,
    this.textHeavy = false,
    this.reduceTransparency,
    this.onTap,
    super.key,
  });

  final Widget child;
  final GlassTier tier;
  final EdgeInsetsGeometry padding;

  /// Use a live BackdropFilter (wrapped in RepaintBoundary). Only for blur over
  /// content this panel does not own and that moves. Defaults to false: the
  /// ambient field is already pre-blurred, so a translucent fill is enough.
  final bool liveBlur;

  /// Text-heavy tier 2/3 panels auto-apply the readability scrim.
  final bool textHeavy;

  /// Override the reduce-transparency swap. When null, read from MediaQuery
  /// (highContrast is used as the proxy signal Flutter exposes).
  final bool? reduceTransparency;

  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool gate = CasaTheme.of(context).mode == CasaThemeMode.gate;
    final bool nested = _GlassScope.of(context);
    final bool solid = reduceTransparency ?? MediaQuery.of(context).highContrast;

    final BorderRadius radius = BorderRadius.circular(tier.radius);

    // Nested glass or reduced transparency or gate: a flat fill, no blur.
    final bool flat = nested || solid || gate;

    final Color fill = _fillFor(colors, tier, nested: nested, flat: flat, gate: gate, solid: solid);

    Widget content = Padding(padding: padding, child: child);

    // Auto text scrim under text-heavy floating/modal glass.
    if (textHeavy && (tier == GlassTier.tier2 || tier == GlassTier.tier3)) {
      content = Stack(
        children: <Widget>[
          Positioned.fill(
            child: IgnorePointer(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  borderRadius: radius,
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: <Color>[const Color(0x00000000), colors.scrimStrong],
                  ),
                ),
              ),
            ),
          ),
          content,
        ],
      );
    }

    Widget panel = DecoratedBox(
      decoration: BoxDecoration(
        color: fill,
        borderRadius: radius,
        border: Border.all(color: colors.hairline, width: 1),
        boxShadow: flat ? const <BoxShadow>[] : CasaShadows.forIndex(tier.shadowIndex, colors),
      ),
      child: content,
    );

    // Specular top rim on tiers 2/3 (never on gate).
    if (tier.hasSpecularRim && !gate) {
      panel = Stack(
        children: <Widget>[
          panel,
          Positioned.fill(
            child: IgnorePointer(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  borderRadius: radius,
                  border: Border(top: BorderSide(color: colors.specular, width: 1)),
                ),
              ),
            ),
          ),
        ],
      );
    }

    // Clip and, for live blur only, wrap a RepaintBoundary + BackdropFilter.
    Widget result = ClipRRect(borderRadius: radius, child: panel);
    if (liveBlur && !flat) {
      result = RepaintBoundary(
        child: ClipRRect(
          borderRadius: radius,
          child: BackdropFilter(
            filter: ui.ImageFilter.blur(sigmaX: tier.sigma, sigmaY: tier.sigma),
            child: panel,
          ),
        ),
      );
    }

    if (onTap != null) {
      result = _Tappable(radius: radius, onTap: onTap!, child: result);
    }

    // Mark scope so descendant glass drops blur (ban on nested glass).
    return _GlassScope(child: result);
  }

  static Color _fillFor(
    CasaColors colors,
    GlassTier tier, {
    required bool nested,
    required bool flat,
    required bool gate,
    required bool solid,
  }) {
    if (gate) return colors.surfaceSolid;
    if (nested) return colors.fillInset; // R1 ban 1: nested glass -> flat inset
    if (solid) return colors.glassSolid; // reduce-transparency swap
    switch (tier) {
      case GlassTier.tier1:
        return colors.fill1;
      case GlassTier.tier2:
        return colors.fill2;
      case GlassTier.tier3:
        return colors.fill3;
    }
  }
}

class _Tappable extends StatelessWidget {
  const _Tappable({required this.radius, required this.onTap, required this.child});

  final BorderRadius radius;
  final VoidCallback onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.transparent,
      child: InkWell(borderRadius: radius, onTap: onTap, child: child),
    );
  }
}
