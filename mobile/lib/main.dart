// CasaPro OS mobile entry point. Opens local storage, wires the provider graph,
// kicks off auth bootstrap, and runs the app.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_ce/hive.dart';

import 'core/app.dart';
import 'core/config/bootstrap.dart';
import 'core/config/providers.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final Box<String> badgeBox = await openBadgeBox();
  final ProviderContainer container = ProviderContainer(
    overrides: [badgeBoxProvider.overrideWithValue(badgeBox)],
  );

  // Resolve the persisted session before the first frame; the router shows the
  // splash until the phase settles.
  await container.read(authControllerProvider.notifier).bootstrap();

  runApp(
    UncontrolledProviderScope(
      container: container,
      child: const CasaApp(),
    ),
  );
}
