<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $paymentMethods = [
            ['code' => 'CASH', 'name' => 'Tunai', 'type' => 'cash', 'sort_order' => 1],
            ['code' => 'TRF-BCA', 'name' => 'Transfer BCA', 'type' => 'transfer', 'sort_order' => 2],
            ['code' => 'TRF-MDR', 'name' => 'Transfer Mandiri', 'type' => 'transfer', 'sort_order' => 3],
            ['code' => 'QRIS', 'name' => 'QRIS', 'type' => 'qris', 'sort_order' => 4],
            ['code' => 'EWALLET', 'name' => 'E-Wallet', 'type' => 'ewallet', 'sort_order' => 5],
        ];

        foreach ($paymentMethods as $paymentMethod) {
            PaymentMethod::updateOrCreate(
                ['code' => $paymentMethod['code']],
                [
                    'name' => $paymentMethod['name'],
                    'type' => $paymentMethod['type'],
                    'sort_order' => $paymentMethod['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
