<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setValue('delay_low_max_hours', config('cargotrace.delay_thresholds.low_max_hours', 6), 'Maximum delay hours classified as LOW severity');
        Setting::setValue('delay_medium_max_hours', config('cargotrace.delay_thresholds.medium_max_hours', 24), 'Maximum delay hours classified as MEDIUM severity');
        Setting::setValue('platform_name', 'SAMOSIR CARGO', 'Platform display brand name');
        Setting::setValue('support_email', 'support@samosircargo.test', 'Operations support email');

        $operator1 = User::where('email', 'operator@samosircargo.test')->firstOrFail();
        $operator2 = User::where('email', 'operator2@samosircargo.test')->firstOrFail();
        $customer1 = User::where('email', 'customer@samosircargo.test')->firstOrFail();
        $customer2 = User::where('email', 'customer2@samosircargo.test')->firstOrFail();
        $customer3 = User::where('email', 'customer3@samosircargo.test')->firstOrFail();

        $carriers = Carrier::all()->keyBy('code');
        $locations = Location::all()->keyBy('code');

        $now = Carbon::now();

        $shipmentsData = [
            [
                'shipment_number' => 'SC-2026-0001',
                'reference_number' => 'PO-NGT-8801',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['MAERSK']->id,
                'origin_location_id' => $locations['IDJKT']->id,
                'destination_location_id' => $locations['NLRTM']->id,
                'created_by' => $operator1->id,
                'cargo_type' => 'Industrial Electronics',
                'total_weight' => 14500.00,
                'total_volume' => 33.200,
                'expected_departure' => $now->copy()->subDays(12),
                'actual_departure' => $now->copy()->subDays(12)->addHours(2),
                'expected_arrival' => $now->copy()->addDays(4),
                'estimated_arrival' => $now->copy()->addDays(5)->addHours(12),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 36.00,
                'delay_severity' => Shipment::DELAY_HIGH,
                'delay_reason' => 'Suez Canal transit congestion & customs document re-verification',
                'notes' => 'High-priority industrial PLC panels in 40ft High Cube container.',
                'items' => [
                    ['sku' => 'ELC-PLC-400', 'name' => 'Industrial Control Panels', 'quantity' => 24, 'unit' => 'PALLET', 'weight' => 9500, 'volume' => 21.2, 'declared_value' => 185000, 'hs_code' => '853710'],
                    ['sku' => 'ELC-INV-220', 'name' => 'Power Inverters 50kW', 'quantity' => 16, 'unit' => 'CRATE', 'weight' => 5000, 'volume' => 12.0, 'declared_value' => 94000, 'hs_code' => '850440'],
                ],
                'events' => [
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -292, 'desc' => 'Shipment order registered in SAMOSIR CARGO by operations desk.'],
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -290, 'desc' => 'Container MSKU-908412 booked on MV Maersk Semarang.'],
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -288, 'desc' => 'Container picked up and gated in at Tanjung Priok CY.'],
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_DEPARTED, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -286, 'desc' => 'Vessel departed Port of Tanjung Priok terminal 3.'],
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_ARRIVED_HUB, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -238, 'desc' => 'Transshipment completed at PSA Singapore Mega Terminal.'],
                    ['code' => 'LKCMB', 'type' => TrackingEvent::TYPE_ARRIVED_HUB, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -140, 'desc' => 'Cleared Indian Ocean leg at Colombo South Hub.'],
                    ['code' => 'EGPSD', 'type' => TrackingEvent::TYPE_EXCEPTION, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -24, 'desc' => 'Held at Port Said anchorage pending customs manifest audit.'],
                ],
                'exceptions' => [
                    [
                        'type' => ShipmentException::TYPE_CUSTOMS_HOLD,
                        'severity' => ShipmentException::SEVERITY_HIGH,
                        'status' => ShipmentException::STATUS_INVESTIGATING,
                        'title' => 'Customs Manifest Discrepancy at Port Said',
                        'description' => 'HS code cross-check requested by transit customs authority prior to canal convoy.',
                        'detected_hours_offset' => -24,
                    ],
                ],
            ],
            [
                'shipment_number' => 'SC-2026-0002',
                'reference_number' => 'PO-NGT-8815',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['GA-CARGO']->id,
                'origin_location_id' => $locations['CGK-AIR']->id,
                'destination_location_id' => $locations['SGSIN']->id,
                'created_by' => $operator1->id,
                'cargo_type' => 'Medical Diagnostics',
                'total_weight' => 1240.50,
                'total_volume' => 4.850,
                'expected_departure' => $now->copy()->subDays(5),
                'actual_departure' => $now->copy()->subDays(5),
                'expected_arrival' => $now->copy()->subDays(4),
                'estimated_arrival' => $now->copy()->subDays(4),
                'actual_arrival' => $now->copy()->subDays(4)->subHours(1),
                'status' => Shipment::STATUS_DELIVERED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_reason' => null,
                'notes' => 'Temperature-controlled air freight (2-8°C) delivered ahead of schedule.',
                'items' => [
                    ['sku' => 'MED-KIT-90', 'name' => 'Diagnostic Reagents Cold Box', 'quantity' => 40, 'unit' => 'BOX', 'weight' => 1240.50, 'volume' => 4.850, 'declared_value' => 62000, 'hs_code' => '382200'],
                ],
                'events' => [
                    ['code' => 'CGK-AIR', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -130, 'desc' => 'Air waybill created for temperature-controlled medical cargo.'],
                    ['code' => 'CGK-AIR', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -126, 'desc' => 'Cargo space confirmed on Garuda Cargo flight GA-832.'],
                    ['code' => 'CGK-AIR', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -123, 'desc' => 'Cold chain containers accepted at CGK Air Cargo terminal.'],
                    ['code' => 'CGK-AIR', 'type' => TrackingEvent::TYPE_DEPARTED, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -120, 'desc' => 'Departed Soekarno-Hatta Cargo Terminal on GA-832.'],
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_DELIVERED, 'status' => Shipment::STATUS_DELIVERED, 'hours_offset' => -97, 'desc' => 'Signed & received by consignee cold warehouse in Singapore.'],
                ],
                'exceptions' => [],
            ],
            [
                'shipment_number' => 'SC-2026-0003',
                'reference_number' => 'BL-PEL-3044',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['MSC']->id,
                'origin_location_id' => $locations['SGSIN']->id,
                'destination_location_id' => $locations['DEHAM']->id,
                'created_by' => $operator2->id,
                'cargo_type' => 'Automotive Spare Parts',
                'total_weight' => 19200.00,
                'total_volume' => 44.500,
                'expected_departure' => $now->copy()->subDays(9),
                'actual_departure' => $now->copy()->subDays(9)->addHours(4),
                'expected_arrival' => $now->copy()->addDays(2),
                'estimated_arrival' => $now->copy()->addDays(2)->addHours(14),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 14.00,
                'delay_severity' => Shipment::DELAY_MEDIUM,
                'delay_reason' => 'Berth congestion at Jebel Ali transshipment terminal',
                'notes' => 'Standard 40ft dry container.',
                'items' => [
                    ['sku' => 'AUTO-BRK-77', 'name' => 'Hydraulic Brake Assemblies', 'quantity' => 32, 'unit' => 'PALLET', 'weight' => 19200, 'volume' => 44.5, 'declared_value' => 142000, 'hs_code' => '870830'],
                ],
                'events' => [
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -230, 'desc' => 'Order registered for Singapore-Hamburg ocean freight.'],
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -225, 'desc' => 'Space confirmed on MSC Orion voyage 261W.'],
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -218, 'desc' => 'Container picked up from Jurong depot.'],
                    ['code' => 'SGSIN', 'type' => TrackingEvent::TYPE_DEPARTED, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -212, 'desc' => 'Vessel sailed from Singapore berth P12.'],
                    ['code' => 'AEJEA', 'type' => TrackingEvent::TYPE_ARRIVED_HUB, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -72, 'desc' => 'Arrived Jebel Ali Hub; queued for feeder transfer.'],
                    ['code' => 'AEJEA', 'type' => TrackingEvent::TYPE_EXCEPTION, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -48, 'desc' => 'Feeder berth delay reported at Jebel Ali Terminal 2.'],
                ],
                'exceptions' => [
                    [
                        'type' => ShipmentException::TYPE_PORT_CONGESTION,
                        'severity' => ShipmentException::SEVERITY_MEDIUM,
                        'status' => ShipmentException::STATUS_OPEN,
                        'title' => 'Jebel Ali Berth Wait Time Exceeded 12 Hours',
                        'description' => 'High vessel queue at Terminal 2 delaying connecting feeder departure.',
                        'detected_hours_offset' => -48,
                    ],
                ],
            ],
            [
                'shipment_number' => 'SC-2026-0004',
                'reference_number' => 'PO-AME-5521',
                'customer_id' => $customer3->id,
                'carrier_id' => $carriers['CMACGM']->id,
                'origin_location_id' => $locations['IDSUB']->id,
                'destination_location_id' => $locations['AUSYD']->id,
                'created_by' => $operator1->id,
                'cargo_type' => 'Processed Cocoa & Coffee',
                'total_weight' => 21000.00,
                'total_volume' => 31.800,
                'expected_departure' => $now->copy()->subDays(4),
                'actual_departure' => $now->copy()->subDays(4),
                'expected_arrival' => $now->copy()->addDays(3),
                'estimated_arrival' => $now->copy()->addDays(3)->addHours(4),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_IN_TRANSIT,
                'is_delayed' => true,
                'delay_hours' => 4.00,
                'delay_severity' => Shipment::DELAY_LOW,
                'delay_reason' => 'Minor rough sea speed reduction south of Java',
                'notes' => 'Ventilated 20ft containers with moisture absorbers.',
                'items' => [
                    ['sku' => 'AGR-COC-01', 'name' => 'Fermented Cocoa Beans Grade A', 'quantity' => 350, 'unit' => 'BAG', 'weight' => 21000, 'volume' => 31.8, 'declared_value' => 98500, 'hs_code' => '180100'],
                ],
                'events' => [
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -120, 'desc' => 'Export shipment created for Surabaya-Sydney route.'],
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -116, 'desc' => 'CMA CGM booking confirmed.'],
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -110, 'desc' => 'Container gated in at Port of Tanjung Perak.'],
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_DEPARTED, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -96, 'desc' => 'Departed Surabaya bound for Sydney Port Botany.'],
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_EXCEPTION, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -36, 'desc' => 'Weather squall advisory south of Java caused 4h speed adjustment.'],
                ],
                'exceptions' => [
                    [
                        'type' => ShipmentException::TYPE_WEATHER_DELAY,
                        'severity' => ShipmentException::SEVERITY_LOW,
                        'status' => ShipmentException::STATUS_RESOLVED,
                        'title' => 'Tropical Squall Advisory in Timor Sea',
                        'description' => 'Vessel reduced speed by 2 knots for 8 hours; resumed normal cruising.',
                        'resolution_notes' => 'Weather cleared; ETA updated with +4h minor variance.',
                        'detected_hours_offset' => -36,
                        'resolved_hours_offset' => -18,
                    ],
                ],
            ],
            [
                'shipment_number' => 'SC-2026-0005',
                'reference_number' => 'PO-NGT-8840',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['DHLGF']->id,
                'origin_location_id' => $locations['IDJKT']->id,
                'destination_location_id' => $locations['USLAX']->id,
                'created_by' => $operator2->id,
                'cargo_type' => 'Textiles & Garments',
                'total_weight' => 8400.00,
                'total_volume' => 26.000,
                'expected_departure' => $now->copy()->addHours(18),
                'actual_departure' => null,
                'expected_arrival' => $now->copy()->addDays(18),
                'estimated_arrival' => $now->copy()->addDays(18),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_PICKED_UP,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_reason' => null,
                'notes' => 'Picked up from Bekasi textile hub, awaiting vessel loading.',
                'items' => [
                    ['sku' => 'TXT-JKT-12', 'name' => 'Export Cotton Apparel Cartons', 'quantity' => 420, 'unit' => 'BOX', 'weight' => 8400, 'volume' => 26.0, 'declared_value' => 76000, 'hs_code' => '620520'],
                ],
                'events' => [
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -30, 'desc' => 'Shipment created and assigned to DHL Global Forwarding.'],
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -20, 'desc' => 'Booking confirmed for trans-Pacific sailing.'],
                    ['code' => 'IDJKT', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -6, 'desc' => 'Cargo picked up from shipper warehouse and staged at port CFS.'],
                ],
                'exceptions' => [],
            ],
            [
                'shipment_number' => 'SC-2026-0006',
                'reference_number' => 'BL-PEL-3099',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['KN-LOG']->id,
                'origin_location_id' => $locations['NLRTM']->id,
                'destination_location_id' => $locations['DEHAM']->id,
                'created_by' => $operator1->id,
                'cargo_type' => 'Precision CNC Components',
                'total_weight' => 4600.00,
                'total_volume' => 11.200,
                'expected_departure' => $now->copy()->addDays(1),
                'actual_departure' => null,
                'expected_arrival' => $now->copy()->addDays(3),
                'estimated_arrival' => $now->copy()->addDays(3),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_BOOKED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_reason' => null,
                'notes' => 'Scheduled cross-border FTL road transport.',
                'items' => [
                    ['sku' => 'CNC-SP-99', 'name' => 'Milled Alloy Housings', 'quantity' => 12, 'unit' => 'CRATE', 'weight' => 4600, 'volume' => 11.2, 'declared_value' => 112000, 'hs_code' => '846693'],
                ],
                'events' => [
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -14, 'desc' => 'Road freight order created.'],
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -8, 'desc' => 'Carrier truck dispatch slot reserved at Maasvlakte.'],
                ],
                'exceptions' => [],
            ],
            [
                'shipment_number' => 'SC-2026-0007',
                'reference_number' => 'PO-AME-5590',
                'customer_id' => $customer3->id,
                'carrier_id' => $carriers['MAERSK']->id,
                'origin_location_id' => $locations['IDSUB']->id,
                'destination_location_id' => $locations['SGSIN']->id,
                'created_by' => $operator2->id,
                'cargo_type' => 'Marine Equipment',
                'total_weight' => 6200.00,
                'total_volume' => 15.000,
                'expected_departure' => $now->copy()->addDays(2),
                'actual_departure' => null,
                'expected_arrival' => $now->copy()->addDays(6),
                'estimated_arrival' => $now->copy()->addDays(6),
                'actual_arrival' => null,
                'status' => Shipment::STATUS_CREATED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_reason' => null,
                'notes' => 'Awaiting shipper commercial invoice finalization.',
                'items' => [
                    ['sku' => 'MAR-PMP-04', 'name' => 'Centrifugal Bilge Pumps', 'quantity' => 10, 'unit' => 'CRATE', 'weight' => 6200, 'volume' => 15.0, 'declared_value' => 54000, 'hs_code' => '841370'],
                ],
                'events' => [
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -3, 'desc' => 'Draft shipment initialized; pending booking confirmation.'],
                    ['code' => 'IDSUB', 'type' => TrackingEvent::TYPE_EXCEPTION, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -2, 'desc' => 'Documentation exception: export packing list signature missing.'],
                ],
                'exceptions' => [
                    [
                        'type' => ShipmentException::TYPE_DOCUMENTATION_ISSUE,
                        'severity' => ShipmentException::SEVERITY_MEDIUM,
                        'status' => ShipmentException::STATUS_OPEN,
                        'title' => 'Missing Export Packing List Signature',
                        'description' => 'Shipper needs to upload signed packing list before gate-in.',
                        'detected_hours_offset' => -2,
                    ],
                ],
            ],
            [
                'shipment_number' => 'SC-2026-0008',
                'reference_number' => 'BL-PEL-2980',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['DHLGF']->id,
                'origin_location_id' => $locations['NLRTM']->id,
                'destination_location_id' => $locations['USLAX']->id,
                'created_by' => $operator1->id,
                'cargo_type' => 'Laboratory Instruments',
                'total_weight' => 3150.00,
                'total_volume' => 9.400,
                'expected_departure' => $now->copy()->subDays(16),
                'actual_departure' => $now->copy()->subDays(16),
                'expected_arrival' => $now->copy()->subDays(2),
                'estimated_arrival' => $now->copy()->subDays(1)->subHours(12),
                'actual_arrival' => $now->copy()->subDays(1)->subHours(12),
                'status' => Shipment::STATUS_DELIVERED,
                'is_delayed' => true,
                'delay_hours' => 12.00,
                'delay_severity' => Shipment::DELAY_MEDIUM,
                'delay_reason' => 'Late vessel berthing at Los Angeles Pier 400',
                'notes' => 'Delivered with shock-watch sensors intact.',
                'items' => [
                    ['sku' => 'LAB-SPC-11', 'name' => 'Mass Spectrometer Units', 'quantity' => 6, 'unit' => 'CRATE', 'weight' => 3150, 'volume' => 9.4, 'declared_value' => 240000, 'hs_code' => '902789'],
                ],
                'events' => [
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_CREATED, 'hours_offset' => -395, 'desc' => 'Laboratory instruments freight order registered.'],
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_BOOKED, 'hours_offset' => -390, 'desc' => 'Carrier space locked for transatlantic vessel.'],
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_STATUS_UPDATE, 'status' => Shipment::STATUS_PICKED_UP, 'hours_offset' => -387, 'desc' => 'Crates collected and sealed with shock-watch monitors.'],
                    ['code' => 'NLRTM', 'type' => TrackingEvent::TYPE_DEPARTED, 'status' => Shipment::STATUS_IN_TRANSIT, 'hours_offset' => -384, 'desc' => 'Departed Rotterdam Maasvlakte terminal.'],
                    ['code' => 'USLAX', 'type' => TrackingEvent::TYPE_DELIVERED, 'status' => Shipment::STATUS_DELIVERED, 'hours_offset' => -36, 'desc' => 'Unloaded and delivered to consignee laboratory in Los Angeles.'],
                ],
                'exceptions' => [],
            ],
        ];

        foreach ($shipmentsData as $item) {
            $items = $item['items'];
            $events = $item['events'];
            $exceptions = $item['exceptions'];
            unset($item['items'], $item['events'], $item['exceptions']);

            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => $item['shipment_number']],
                $item
            );

            if ($shipment->items()->count() === 0) {
                foreach ($items as $line) {
                    ShipmentItem::create(array_merge($line, ['shipment_id' => $shipment->id]));
                }
            }

            if ($shipment->trackingEvents()->count() === 0) {
                foreach ($events as $ev) {
                    $loc = $locations[$ev['code']];
                    $locName = $loc->name . ' (' . $loc->city . ')';
                    TrackingEvent::create([
                        'shipment_id' => $shipment->id,
                        'location_id' => $loc->id,
                        'recorded_by' => $shipment->created_by,
                        'created_by' => $shipment->created_by,
                        'event_type' => $ev['type'],
                        'tracking_source' => TrackingEvent::SOURCE_MANUAL,
                        'is_simulation' => false,
                        'status' => $ev['status'],
                        'location_name' => $locName,
                        'location' => $locName,
                        'latitude' => $loc->latitude,
                        'longitude' => $loc->longitude,
                        'description' => $ev['desc'],
                        'event_time' => $now->copy()->addHours($ev['hours_offset']),
                    ]);
                }
            }

            if ($shipment->exceptions()->count() === 0) {
                foreach ($exceptions as $exc) {
                    ShipmentException::create([
                        'shipment_id' => $shipment->id,
                        'reported_by' => $operator1->id,
                        'resolved_by' => ($exc['status'] === ShipmentException::STATUS_RESOLVED) ? $operator2->id : null,
                        'type' => $exc['type'],
                        'severity' => $exc['severity'],
                        'status' => $exc['status'],
                        'title' => $exc['title'],
                        'description' => $exc['description'],
                        'resolution_notes' => $exc['resolution_notes'] ?? null,
                        'detected_at' => $now->copy()->addHours($exc['detected_hours_offset']),
                        'resolved_at' => isset($exc['resolved_hours_offset']) ? $now->copy()->addHours($exc['resolved_hours_offset']) : null,
                    ]);
                }
            }
        }

        if (Notification::count() === 0) {
            $s1 = Shipment::where('shipment_number', 'SC-2026-0001')->first();
            $s3 = Shipment::where('shipment_number', 'SC-2026-0003')->first();
            $s7 = Shipment::where('shipment_number', 'SC-2026-0007')->first();

            Notification::create([
                'user_id' => $customer1->id,
                'shipment_id' => $s1?->id,
                'type' => 'EXCEPTION_ALERT',
                'title' => 'Customs Hold on SC-2026-0001',
                'message' => 'Shipment SC-2026-0001 has a HIGH severity customs hold at Port Said (+36h estimated delay).',
                'data' => ['shipment_number' => 'SC-2026-0001', 'severity' => 'HIGH'],
            ]);

            Notification::create([
                'user_id' => $customer2->id,
                'shipment_id' => $s3?->id,
                'type' => 'DELAY_ALERT',
                'title' => 'ETA Updated for SC-2026-0003',
                'message' => 'Port congestion at Jebel Ali added an estimated 14 hours delay to shipment SC-2026-0003.',
                'data' => ['shipment_number' => 'SC-2026-0003', 'delay_hours' => 14],
            ]);

            Notification::create([
                'user_id' => $customer3->id,
                'shipment_id' => $s7?->id,
                'type' => 'DOCUMENTATION_REQUIRED',
                'title' => 'Action Needed: SC-2026-0007 Packing List',
                'message' => 'Please provide a signed export packing list so SC-2026-0007 can proceed to booking.',
                'data' => ['shipment_number' => 'SC-2026-0007'],
            ]);
        }

        if (AuditLog::count() === 0) {
            $s1 = Shipment::where('shipment_number', 'SC-2026-0001')->first();
            AuditLog::create([
                'user_id' => $operator1->id,
                'action' => 'SHIPMENT_CREATED',
                'entity_type' => 'Shipment',
                'entity_id' => $s1?->id,
                'old_values' => null,
                'new_values' => ['shipment_number' => 'SC-2026-0001', 'status' => 'CREATED'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SAMOSIR CARGO Seeder',
                'created_at' => $now->copy()->subDays(12),
            ]);

            AuditLog::create([
                'user_id' => $operator1->id,
                'action' => 'EXCEPTION_REPORTED',
                'entity_type' => 'ShipmentException',
                'entity_id' => $s1?->exceptions()->first()?->id,
                'old_values' => null,
                'new_values' => ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'status' => 'INVESTIGATING'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SAMOSIR CARGO Seeder',
                'created_at' => $now->copy()->subHours(24),
            ]);
        }
    }
}
