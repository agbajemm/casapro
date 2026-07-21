// The Field set: floating labels, numeric inputmode where apt, on-token glass
// styling, error state. Used by login, OTP and every later form.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../tokens/colors.dart';
import '../tokens/typography.dart';
import '../theme/casa_theme.dart';

/// A single-line text field with a floating label and CasaPro glass styling.
class CasaTextField extends StatelessWidget {
  const CasaTextField({
    required this.label,
    this.controller,
    this.hintText,
    this.keyboardType,
    this.obscureText = false,
    this.errorText,
    this.autofillHints,
    this.textInputAction,
    this.onSubmitted,
    this.onChanged,
    this.enabled = true,
    this.autofocus = false,
    super.key,
  });

  final String label;
  final TextEditingController? controller;
  final String? hintText;
  final TextInputType? keyboardType;
  final bool obscureText;
  final String? errorText;
  final Iterable<String>? autofillHints;
  final TextInputAction? textInputAction;
  final ValueChanged<String>? onSubmitted;
  final ValueChanged<String>? onChanged;
  final bool enabled;
  final bool autofocus;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final OutlineInputBorder border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: BorderSide(color: colors.hairline, width: 1),
    );

    return TextField(
      controller: controller,
      keyboardType: keyboardType,
      obscureText: obscureText,
      autofillHints: autofillHints,
      textInputAction: textInputAction,
      onSubmitted: onSubmitted,
      onChanged: onChanged,
      enabled: enabled,
      autofocus: autofocus,
      style: TextStyle(
        fontFamily: CasaFonts.sans,
        fontSize: CasaTextSizes.body,
        color: colors.textPrimary,
      ),
      cursorColor: CasaPalette.gold,
      decoration: InputDecoration(
        labelText: label,
        hintText: hintText,
        errorText: errorText,
        filled: true,
        fillColor: colors.fill1,
        labelStyle: TextStyle(color: colors.textSecondary, fontFamily: CasaFonts.sans),
        floatingLabelStyle: const TextStyle(color: CasaPalette.gold, fontFamily: CasaFonts.sans),
        errorStyle: const TextStyle(color: CasaPalette.coral, fontFamily: CasaFonts.sans),
        enabledBorder: border,
        border: border,
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: CasaPalette.gold, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: CasaPalette.coral, width: 1),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: CasaPalette.coral, width: 2),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
      ),
    );
  }
}

/// A single numeric one-time-code field (OTP). Numeric inputmode, one-time-code
/// autofill, auto-submit when [length] digits are entered (SYNTHESIS 2.4).
class CasaOtpField extends StatelessWidget {
  const CasaOtpField({
    required this.controller,
    this.length = 6,
    this.onCompleted,
    this.onChanged,
    this.autofocus = true,
    this.enabled = true,
    super.key,
  });

  final TextEditingController controller;
  final int length;
  final ValueChanged<String>? onCompleted;
  final ValueChanged<String>? onChanged;
  final bool autofocus;
  final bool enabled;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return TextField(
      controller: controller,
      autofocus: autofocus,
      enabled: enabled,
      keyboardType: TextInputType.number,
      textAlign: TextAlign.center,
      maxLength: length,
      autofillHints: const <String>[AutofillHints.oneTimeCode],
      inputFormatters: <TextInputFormatter>[
        FilteringTextInputFormatter.digitsOnly,
        LengthLimitingTextInputFormatter(length),
      ],
      style: const TextStyle(
        fontFamily: CasaFonts.mono,
        fontSize: 32,
        fontWeight: FontWeight.w600,
        letterSpacing: 12,
      ),
      cursorColor: CasaPalette.gold,
      onChanged: (String value) {
        onChanged?.call(value);
        if (value.length == length) onCompleted?.call(value);
      },
      decoration: InputDecoration(
        counterText: '',
        filled: true,
        fillColor: colors.fill1,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16),
          borderSide: BorderSide(color: colors.hairline, width: 1),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: CasaPalette.gold, width: 2),
        ),
        contentPadding: const EdgeInsets.symmetric(vertical: 20),
      ),
    );
  }
}
