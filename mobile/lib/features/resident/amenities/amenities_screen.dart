// Amenities: the bookable facilities, a way into availability, and a link to the
// resident's own reservations.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'amenities_controller.dart';
import 'amenity_models.dart';
import 'availability_screen.dart';
import 'reservations_screen.dart';

class AmenitiesScreen extends ConsumerWidget {
  const AmenitiesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final AsyncValue<List<Amenity>> amenities = ref.watch(amenitiesListProvider);
    return ResidentPage(
      title: 'Amenities',
      actions: <Widget>[
        IconButton(
          tooltip: 'My reservations',
          icon: const Icon(Icons.event_available),
          onPressed: () => Navigator.of(context).push<void>(
            MaterialPageRoute<void>(builder: (_) => const ReservationsScreen()),
          ),
        ),
      ],
      body: amenities.when(
        loading: () => const ResidentListSkeleton(),
        error: (Object e, _) => ResidentErrorState(
          code: e is ApiException ? e.code : ApiErrorCode.unknown,
          onRetry: () => ref.invalidate(amenitiesListProvider),
        ),
        data: (List<Amenity> list) {
          if (list.isEmpty) {
            return const ResidentMessageState(
              icon: Icons.pool,
              title: 'No amenities yet',
              message: 'Bookable facilities like the pool, gym and hall appear here.',
            );
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(amenitiesListProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(CasaSpace.lg),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
              itemBuilder: (BuildContext context, int index) => _AmenityTile(amenity: list[index]),
            ),
          );
        },
      ),
    );
  }
}

class _AmenityTile extends StatelessWidget {
  const _AmenityTile({required this.amenity});

  final Amenity amenity;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => AvailabilityScreen(amenity: amenity)),
      ),
      child: Row(
        children: <Widget>[
          const Icon(Icons.event, color: CasaPalette.goldSoft),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(amenity.name, style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                if (amenity.category != null)
                  Text(amenity.category!, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
              ],
            ),
          ),
          if (amenity.isPaid)
            const StatusChip(status: CasaStatus.info, label: 'Paid')
          else
            const StatusChip(status: CasaStatus.positive, label: 'Free'),
        ],
      ),
    );
  }
}
