// Bootstrap: opens local storage so the app and the integration test wire the
// foundation identically. Returns the opened badge box; callers build the
// provider overrides (keeps this file free of Riverpod type names).
import 'package:hive_ce_flutter/hive_ce_flutter.dart';

import '../offline/offline_cache.dart';

/// Opens Hive and the badge box. Call once before running the app.
Future<Box<String>> openBadgeBox() async {
  await Hive.initFlutter();
  return Hive.openBox<String>(OfflineCache.badgeBoxName);
}
