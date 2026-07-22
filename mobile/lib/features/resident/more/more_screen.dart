// The More hub (the More tab frame body): links to every resident surface not on
// the primary task home, including profile, community, amenities, visitor codes,
// WiFi, maintenance and the emergency SOS.
import 'package:flutter/material.dart';

import '../../../design/design.dart';
import '../access/access_codes_screen.dart';
import '../amenities/amenities_screen.dart';
import '../community/community_screen.dart';
import '../deliveries/ui/deliveries_screen.dart';
import '../profile/profile_screen.dart';
import '../sos/sos_screen.dart';
import '../tickets/tickets_screen.dart';
import '../wifi/wifi_screen.dart';

class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final List<_Entry> entries = <_Entry>[
      _Entry(Icons.qr_code_2, 'Visitor codes', () => const AccessCodesScreen()),
      _Entry(Icons.local_shipping_outlined, 'Deliveries', () => const DeliveriesScreen()),
      _Entry(Icons.build_circle_outlined, 'Maintenance', () => const TicketsScreen()),
      _Entry(Icons.pool, 'Amenities', () => const AmenitiesScreen()),
      _Entry(Icons.wifi, 'WiFi', () => const WifiScreen()),
      _Entry(Icons.campaign_outlined, 'Community', () => const CommunityScreen()),
      _Entry(Icons.person_outline, 'Profile and settings', () => const ProfileScreen()),
    ];

    return ListView(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, CasaSpace.xl),
      children: <Widget>[
        for (final _Entry e in entries) ...<Widget>[
          _Row(entry: e),
          const SizedBox(height: CasaSpace.md),
        ],
        const SizedBox(height: CasaSpace.md),
        _SosRow(),
      ],
    );
  }
}

class _Entry {
  const _Entry(this.icon, this.label, this.builder);

  final IconData icon;
  final String label;
  final Widget Function() builder;
}

class _Row extends StatelessWidget {
  const _Row({required this.entry});

  final _Entry entry;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => entry.builder()),
      ),
      child: Row(
        children: <Widget>[
          Icon(entry.icon, color: CasaPalette.goldSoft),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Text(entry.label, style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
          ),
          Icon(Icons.chevron_right, color: colors.textSecondary),
        ],
      ),
    );
  }
}

class _SosRow extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => const SosScreen()),
      ),
      child: Row(
        children: <Widget>[
          const Icon(Icons.emergency_outlined, color: CasaPalette.coral),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  'Emergency SOS',
                  style: TextStyle(
                    color: CasaTheme.of(context).colors.textPrimary,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                Text(
                  'Hold to alert security and the gate',
                  style: TextStyle(
                    color: CasaTheme.of(context).colors.textSecondary,
                    fontSize: CasaTextSizes.caption,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: CasaPalette.coral),
        ],
      ),
    );
  }
}
