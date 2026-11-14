<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $carriers = [
            [
                'code' => 'POL-SEA',
                'name' => 'Pacific Ocean Lines',
                'mode' => 'SEA',
                'contact_email' => 'dispatch@pacific-ocean-lines.test',
                'contact_phone' => '+65-6111-2233',
                'tracking_url_template' => 'https://pol.test/track/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'NCE-SEA',
                'name' => 'Nusantara Cargo Express',
                'mode' => 'SEA',
                'contact_email' => 'ops@nusantara-cargo.test',
                'contact_phone' => '+62-21-4390-1122',
                'tracking_url_template' => 'https://nce.test/track/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'REF-SEA',
                'name' => 'Rotterdam EuroFreighter B.V.',
                'mode' => 'SEA',
                'contact_email' => 'operations@eurofreighter.test',
                'contact_phone' => '+31-10-8899-001',
                'tracking_url_template' => 'https://eurofreighter.test/vessels/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'GAL-AIR',
                'name' => 'Global Sky Cargo Ltd.',
                'mode' => 'AIR',
                'contact_email' => 'airfreight@globalsky.test',
                'contact_phone' => '+971-4-299-8800',
                'tracking_url_template' => 'https://globalsky.test/awb/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'SRF-AIR',
                'name' => 'Silk Road Air Express',
                'mode' => 'AIR',
                'contact_email' => 'booking@silkroad-air.test',
                'contact_phone' => '+86-21-6834-5500',
                'tracking_url_template' => 'https://silkroad-air.test/cargo/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'EID-ROA',
                'name' => 'Euro-Intermodal Drayage',
                'mode' => 'ROAD',
                'contact_email' => 'haulage@euro-intermodal.test',
                'contact_phone' => '+49-40-3322-1100',
                'tracking_url_template' => 'https://euro-intermodal.test/cmr/{tracking_number}',
                'is_active' => true,
            ],
            [
                'code' => 'TRN-ROA',
                'name' => 'Trans-Nusantara Haulage & Drayage',
                'mode' => 'ROAD',
                'contact_email' => 'logistics@transnusantara.test',
                'contact_phone' => '+62-21-5500-6677',
                'tracking_url_template' => 'https://transnusantara.test/fleet/{tracking_number}',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $data) {
            Carrier::firstOrCreate(['code' => $data['code']], $data);
        }
    }
}

