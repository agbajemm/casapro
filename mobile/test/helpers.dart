// Shared test harness: wraps a widget under test in a ProviderScope and a
// CasaPro-themed MaterialApp so primitives read tokens and reduce-motion.
//
// Note: Riverpod's `Override` type is not publicly nameable in 3.x, so this
// helper takes no overrides; a test that needs them wraps its own ProviderScope.
import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

Widget wrapForTest(Widget child, {CasaThemeMode mode = CasaThemeMode.dark}) {
  return ProviderScope(
    child: MaterialApp(
      theme: buildCasaTheme(mode),
      home: Scaffold(body: child),
    ),
  );
}
