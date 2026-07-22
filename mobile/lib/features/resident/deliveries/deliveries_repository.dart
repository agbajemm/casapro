// Deliveries repository (deliveries.md 2.1). Tenant-scoped delivery endpoints
// (X-Estate-Id attached by the client) plus the NO-TENANT `/me/saved-vendors`
// and `/me/occupancies` surfaces. Expecting a delivery is IDEMPOTENT (it mints an
// access credential): a retry never mints a second code.
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'delivery_models.dart';
import 'vendor_models.dart';

class DeliveriesRepository {
  DeliveriesRepository(this._client);

  final ApiClient _client;

  // ---- Deliveries ---------------------------------------------------------

  /// The caller's deliveries (deliveries.md 2.1). Optional `?status`/`?kind`.
  Future<List<Delivery>> list({String? status, String? kind}) async {
    final ApiListResponse<Delivery> res = await _client.getList<Delivery>(
      '/deliveries',
      Delivery.fromJson,
      query: <String, dynamic>{
        'status': ?status,
        'kind': ?kind,
      },
    );
    return res.data;
  }

  /// A single delivery with its immutable `delivery_events` trail (2.1).
  Future<Delivery> get(int id) async {
    final ApiResponse<Delivery> res =
        await _client.getObject<Delivery>('/deliveries/$id', Delivery.fromJson);
    return res.data;
  }

  /// Expect a delivery (3.1). Mints a `purpose: delivery` code. IDEMPOTENT.
  /// When [preference] is [DropPreference.handToStaff], [namedOccupancyId] must
  /// carry a registered occupant of [unitId] (server validates).
  Future<Delivery> expect({
    required int unitId,
    required String vendor,
    required DropPreference preference,
    String? description,
    String? courierPhone,
    DeliveryWindow? window,
    bool perishable = false,
    int? savedVendorId,
    int? namedOccupancyId,
  }) async {
    final Map<String, dynamic> body = <String, dynamic>{
      'unit_id': unitId,
      'vendor': vendor,
      'kind': 'expected',
      'drop_preference': dropPreferenceWire(preference),
      'perishable': perishable,
      if (description != null && description.isNotEmpty) 'description': description,
      if (courierPhone != null && courierPhone.isNotEmpty) 'courier_phone': courierPhone,
      if (window != null && (window.from != null || window.to != null))
        'expected_window': <String, dynamic>{
          if (window.from != null) 'from': window.from!.toUtc().toIso8601String(),
          if (window.to != null) 'to': window.to!.toUtc().toIso8601String(),
        },
      'saved_vendor_id': ?savedVendorId,
      if (preference == DropPreference.handToStaff && namedOccupancyId != null)
        'named_occupancy_id': namedOccupancyId,
    };
    final ApiResponse<Delivery> res = await _client.post<Delivery>(
      '/deliveries',
      Delivery.fromJson,
      body: body,
      idempotent: true,
    );
    return res.data;
  }

  /// Ask the gate to hold the parcel for later collection (2.1).
  Future<Delivery> hold(int id) async {
    final ApiResponse<Delivery> res =
        await _client.post<Delivery>('/deliveries/$id/hold', Delivery.fromJson);
    return res.data;
  }

  /// Authorize the arrival resolution (3.2). `let_up` / `hold_at_gate` need no
  /// occupant; `hand_to_staff` carries the validated [namedOccupancyId]. This
  /// sets intent only: the gate still runs the M3 badge check at handover.
  Future<Delivery> release(int id, ReleaseResolution resolution, {int? namedOccupancyId}) async {
    final Map<String, dynamic> body = <String, dynamic>{
      'resolution': releaseResolutionWire(resolution),
      if (resolution == ReleaseResolution.handToStaff && namedOccupancyId != null)
        'named_occupancy_id': namedOccupancyId,
    };
    final ApiResponse<Delivery> res =
        await _client.post<Delivery>('/deliveries/$id/release', Delivery.fromJson, body: body);
    return res.data;
  }

  // ---- Saved vendors (NO-TENANT, owner-only) ------------------------------

  Future<List<SavedVendor>> savedVendors() async {
    final ApiListResponse<SavedVendor> res = await _client.getList<SavedVendor>(
      '/me/saved-vendors',
      SavedVendor.fromJson,
      noTenant: true,
    );
    return res.data;
  }

  Future<SavedVendor> createSavedVendor(String label, DropPreference preference) async {
    final ApiResponse<SavedVendor> res = await _client.post<SavedVendor>(
      '/me/saved-vendors',
      SavedVendor.fromJson,
      body: <String, dynamic>{'label': label, 'default_preference': dropPreferenceWire(preference)},
      noTenant: true,
    );
    return res.data;
  }

  Future<SavedVendor> updateSavedVendor(int id, {String? label, DropPreference? preference}) async {
    final ApiResponse<SavedVendor> res = await _client.patch<SavedVendor>(
      '/me/saved-vendors/$id',
      SavedVendor.fromJson,
      body: <String, dynamic>{
        'label': ?label,
        if (preference != null) 'default_preference': dropPreferenceWire(preference),
      },
      noTenant: true,
    );
    return res.data;
  }

  Future<void> deleteSavedVendor(int id) async {
    await _client.delete('/me/saved-vendors/$id', noTenant: true);
  }

  // ---- Occupancy (unit + household members) -------------------------------

  /// The caller's own occupancies (core.md `GET /me/occupancies`, NO-TENANT).
  Future<List<ResidentOccupancy>> myOccupancies() async {
    final ApiListResponse<ResidentOccupancy> res = await _client.getList<ResidentOccupancy>(
      '/me/occupancies',
      ResidentOccupancy.fromJson,
      noTenant: true,
    );
    return res.data;
  }

  /// The household members / domestic staff registered under a primary occupancy
  /// (identity.md 2.5, `GET /occupancies/{occupancy}/members`). These are the
  /// candidates for "hand to named household member".
  Future<List<HouseholdMember>> householdMembers(int occupancyId) async {
    final ApiListResponse<HouseholdMember> res = await _client.getList<HouseholdMember>(
      '/occupancies/$occupancyId/members',
      HouseholdMember.fromJson,
    );
    return res.data;
  }
}
