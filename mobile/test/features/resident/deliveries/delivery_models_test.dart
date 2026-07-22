// Delivery DTO + offline-cache tests (F6): the frozen-contract response parses,
// status maps onto the four tracker stages, and the offline cache form strips the
// access-code plaintext and courier PII before anything touches disk
// (SECURITY.md F-mobile 11/12).
import 'package:casapro_app/features/resident/deliveries/data/deliveries_cache.dart';
import 'package:casapro_app/features/resident/deliveries/delivery_models.dart';
import 'package:casapro_app/features/resident/deliveries/vendor_models.dart';
import 'package:casapro_app/core/offline/offline_cache.dart' show Stamped;
import 'package:flutter_test/flutter_test.dart';

/// The frozen POST /deliveries 201 example (deliveries.md 3.1).
Map<String, dynamic> _expectedResponse() => <String, dynamic>{
      'id': 90551,
      'status': 'expected',
      'kind': 'expected',
      'vendor': 'Chowdeck',
      'description': 'Jollof and drinks',
      'drop_preference': 'call_me',
      'perishable': true,
      'unit': <String, dynamic>{'id': 5031, 'label': 'B-1204'},
      'access_code': <String, dynamic>{
        'id': 55190,
        'code': '704518',
        'qr_token': 'gate_a1b2',
        'purpose': 'delivery',
        'type': 'single',
        'max_uses': 1,
        'window': <String, dynamic>{
          'starts_at': '2026-07-21T16:30:00Z',
          'ends_at': '2026-07-21T19:30:00Z',
        },
      },
      'expected_window': <String, dynamic>{
        'from': '2026-07-21T17:00:00Z',
        'to': '2026-07-21T19:00:00Z',
      },
      'courier_phone': '+2348055556666',
      'created_at': '2026-07-21T16:25:00Z',
    };

void main() {
  group('Delivery DTO', () {
    test('parses the frozen create response', () {
      final Delivery d = Delivery.fromJson(_expectedResponse());
      expect(d.id, 90551);
      expect(d.status, DeliveryStatus.expected);
      expect(d.vendor, 'Chowdeck');
      expect(d.perishable, isTrue);
      expect(d.unitId, 5031);
      expect(d.unitLabel, 'B-1204');
      expect(d.dropPreference, DropPreference.callMe);
      expect(d.code?.code, '704518');
      expect(d.code?.qrToken, 'gate_a1b2');
      expect(d.expectedWindow?.to, DateTime.utc(2026, 7, 21, 19));
      expect(d.courierPhone, '+2348055556666');
    });

    test('maps every wire status onto the right tracker stage', () {
      expect(trackerStageOf(DeliveryStatus.expected), TrackerStage.expected);
      expect(trackerStageOf(DeliveryStatus.arrived), TrackerStage.arrived);
      expect(trackerStageOf(DeliveryStatus.inCustody), TrackerStage.custody);
      // out_for_handover collapses into the custody stage (mirrors the web tracker).
      expect(trackerStageOf(DeliveryStatus.outForHandover), TrackerStage.custody);
      expect(trackerStageOf(DeliveryStatus.collected), TrackerStage.collected);
    });

    test('canAct only while the parcel is live at or past the gate', () {
      Delivery at(String status) => Delivery.fromJson(<String, dynamic>{'id': 1, 'status': status});
      expect(at('expected').canAct, isFalse);
      expect(at('arrived').canAct, isTrue);
      expect(at('in_custody').canAct, isTrue);
      expect(at('collected').canAct, isFalse);
    });

    test('parses the delivery_events trail into stages', () {
      final Delivery d = Delivery.fromJson(<String, dynamic>{
        'id': 5,
        'status': 'in_custody',
        'delivery_events': <Map<String, dynamic>>[
          <String, dynamic>{
            'type': 'delivery.arrived',
            'actor': <String, dynamic>{'name': 'Guard J'},
            'created_at': '2026-07-21T17:05:00Z',
          },
          <String, dynamic>{
            'type': 'delivery.in_custody',
            'actor': <String, dynamic>{'name': 'Guard J'},
            'created_at': '2026-07-21T17:10:00Z',
          },
        ],
      });
      expect(d.events.length, 2);
      expect(d.events.first.stage, TrackerStage.arrived);
      expect(d.events.first.actorName, 'Guard J');
    });
  });

  group('offline cache credential strip', () {
    test('toCacheJson removes the code, qr token and courier phone', () {
      final Delivery d = Delivery.fromJson(_expectedResponse());
      final Map<String, dynamic> cache = d.toCacheJson();
      expect(cache['access_code'], isNull);
      expect(cache['courier_phone'], isNull);
      // But the state fields survive.
      expect(cache['status'], 'expected');
      expect(cache['vendor'], 'Chowdeck');
    });

    test('the in-memory cache round-trip never persists the plaintext code', () async {
      final InMemoryDeliveriesCache cache = InMemoryDeliveriesCache();
      await cache.write(7, <Delivery>[Delivery.fromJson(_expectedResponse())]);
      final Stamped<List<Delivery>>? read = await cache.read(7);
      expect(read, isNotNull);
      expect(read!.value.single.code, isNull);
      expect(read.value.single.courierPhone, isNull);
      expect(read.value.single.status, DeliveryStatus.expected);
    });
  });

  group('SavedVendor + HouseholdMember DTOs', () {
    test('saved vendor parses label and default preference', () {
      final SavedVendor v = SavedVendor.fromJson(
        <String, dynamic>{'id': 3, 'label': 'Dispatch rider', 'default_preference': 'leave_at_gate'},
      );
      expect(v.id, 3);
      expect(v.label, 'Dispatch rider');
      expect(v.defaultPreference, DropPreference.leaveAtGate);
    });

    test('household member reads the occupancy id and name (identity.md 3.6 shape)', () {
      final HouseholdMember m = HouseholdMember.fromJson(<String, dynamic>{
        'id': 90455,
        'role': 'domestic_staff',
        'parent_occupancy_id': 90210,
        'name': 'Grace Udo',
        'status': 'active',
      });
      expect(m.occupancyId, 90455);
      expect(m.name, 'Grace Udo');
      expect(m.isActive, isTrue);
      expect(m.roleLabel, 'Domestic staff');
    });
  });
}
