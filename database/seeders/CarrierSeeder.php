<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'name' => 'Maersk Line',
                'code' => 'MAERSK',
                'mode' => Carrier::MODE_SEA,
                'contact_email' => 'ops@maersk-partner.test',
                'contact_phone' => '+45-33-63-33-63',
                'tracking_url_template' => 'https://www.maersk.com/tracking/{tracking_number}',
                'is_active' => true,
            ],
            [
                'name' => 'MSC Mediterranean Shipping',
                'code' => 'MSC',
                'mode' => Carrier::MODE_SEA,
                'contact_email' => 'support@msc-partner.test',
                'contact_phone' => '+41-22-703-8888',
                'tracking_url_template' => 'https://www.msc.com/track-a-shipment?agencyPath=msc&trackingNumber={tracking_number}',
                'is_active' => true,
            ],
            [
                'name' => 'CMA CGM Group',
                'code' => 'CMACGM',
                'mode' => Carrier::MODE_SEA,
                'contact_email' => 'dispatch@cmacgm-partner.test',
                'contact_phone' => '+33-4-88-91-90-00',
                'tracking_url_template' => 'https://www.cma-cgm.com/ebusiness/tracking/search?Reference={tracking_number}',
                'is_active' => true,
            ],
            [
                'name' => 'DHL Global Forwarding',
                'code' => 'DHLGF',
                'mode' => Carrier::MODE_MULTIMODAL,
                'contact_email' => 'freight@dhl-partner.test',
                'contact_phone' => '+49-228-182-0',
                'tracking_url_template' => 'https://www.dhl.com/global-en/home/tracking.html?tracking-id={tracking_number}',
                'is_active' => true,
            ],
            [
                'name' => 'Garuda Indonesia Cargo',
                'code' => 'GA-CARGO',
                'mode' => Carrier::MODE_AIR,
                'contact_email' => 'cargo@garuda-partner.test',
                'contact_phone' => '+62-21-2560-1200',
                'tracking_url_template' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Kuehne+Nagel Logistics',
                'code' => 'KN-LOG',
                'mode' => Carrier::MODE_LAND,
                'contact_email' => 'eu-desk@kn-partner.test',
                'contact_phone' => '+41-44-786-9511',
                'tracking_url_template' => null,
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(['code' => $carrier['code']], $carrier);
        }
    }
}
