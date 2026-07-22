// Tab frames the resident shell renders. F1 shipped honest placeholders here and
// named this file the F2 handoff point ("the four frames F2 fills"). F2 now
// delegates each frame to its feature screen under lib/features/resident/**;
// the frame classes keep their names so app_router.dart needs no change. Each
// frame is wrapped in the resident text-scale scope so the A / A+ / A++ control
// applies on the tabs too. (Handoff logged in docs/qa/REQUESTS.md.)
import 'package:flutter/material.dart';

import '../../features/resident/badge/badge_screen.dart';
import '../../features/resident/home/resident_home_screen.dart';
import '../../features/resident/more/more_screen.dart';
import '../../features/resident/payments/pay_screen.dart';
import '../../features/resident/profile/text_scale.dart';

class HomeFrame extends StatelessWidget {
  const HomeFrame({super.key});

  @override
  Widget build(BuildContext context) =>
      const ResidentTextScaleScope(child: ResidentHomeScreen());
}

class PayFrame extends StatelessWidget {
  const PayFrame({super.key});

  @override
  Widget build(BuildContext context) => const ResidentTextScaleScope(child: PayScreen());
}

class BadgeFrame extends StatelessWidget {
  const BadgeFrame({super.key});

  @override
  Widget build(BuildContext context) => const ResidentTextScaleScope(child: BadgeScreen());
}

class MoreFrame extends StatelessWidget {
  const MoreFrame({super.key});

  @override
  Widget build(BuildContext context) => const ResidentTextScaleScope(child: MoreScreen());
}
