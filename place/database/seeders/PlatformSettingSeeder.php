<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'default_commission_percent' => ['3', 'Komisi platform default (%)'],
            'platform_fee' => ['1000', 'Biaya layanan buyer per checkout (Rupiah)'],
            'payment_ttl_hours' => ['24', 'Batas waktu pembayaran invoice (jam)'],
            'seller_process_sla_hours' => ['48', 'SLA seller memproses pesanan (jam)'],
            'auto_complete_hours' => ['48', 'Auto-complete setelah delivered tanpa dispute (jam)'],
        ];

        foreach ($settings as $key => [$value, $description]) {
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'description' => $description],
            );
        }
    }
}
