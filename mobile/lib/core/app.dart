// CasaApp: the root MaterialApp.router. Dark is the default theme; light is
// first-class. Motion follows the OS reduce-motion signal via MotionOsSync so
// every screen reads one flag.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../design/design.dart';
import 'router/app_router.dart';

class CasaApp extends ConsumerWidget {
  const CasaApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);
    return MaterialApp.router(
      title: 'CasaPro',
      debugShowCheckedModeBanner: false,
      theme: buildCasaTheme(CasaThemeMode.light),
      darkTheme: buildCasaTheme(CasaThemeMode.dark),
      // Dark default (brand), light supported.
      themeMode: ThemeMode.dark,
      routerConfig: router,
      builder: (BuildContext context, Widget? child) => MotionOsSync(child: child ?? const SizedBox.shrink()),
    );
  }
}
