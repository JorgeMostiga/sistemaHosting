<?php

namespace Database\Seeders;

use App\Models\Tld;
use Illuminate\Database\Seeder;

class TldSeeder extends Seeder
{
    public function run(): void
    {
        $tlds = [
            ['tld' => 'com', 'category' => 'gtld', 'register_price' => 45.00, 'renew_price' => 55.00, 'transfer_price' => 45.00, 'whois_server' => 'whois.verisign-grs.com', 'is_featured' => true, 'sort_order' => 1],
            ['tld' => 'pe', 'category' => 'cctld', 'register_price' => 110.00, 'renew_price' => 110.00, 'transfer_price' => 110.00, 'whois_server' => 'whois.nic.pe', 'is_featured' => true, 'sort_order' => 2],
            ['tld' => 'com.pe', 'category' => 'cctld', 'register_price' => 90.00, 'renew_price' => 90.00, 'transfer_price' => 90.00, 'whois_server' => 'whois.nic.pe', 'is_featured' => true, 'sort_order' => 3],
            ['tld' => 'net', 'category' => 'gtld', 'register_price' => 55.00, 'renew_price' => 65.00, 'transfer_price' => 55.00, 'whois_server' => 'whois.verisign-grs.com', 'is_featured' => true, 'sort_order' => 4],
            ['tld' => 'org', 'category' => 'gtld', 'register_price' => 50.00, 'renew_price' => 60.00, 'transfer_price' => 50.00, 'whois_server' => 'whois.pir.org', 'is_featured' => true, 'sort_order' => 5],
            ['tld' => 'io', 'category' => 'new_gtld', 'register_price' => 180.00, 'renew_price' => 200.00, 'transfer_price' => 180.00, 'sort_order' => 6],
            ['tld' => 'dev', 'category' => 'new_gtld', 'register_price' => 60.00, 'renew_price' => 70.00, 'transfer_price' => 60.00, 'sort_order' => 7],
            ['tld' => 'app', 'category' => 'new_gtld', 'register_price' => 65.00, 'renew_price' => 75.00, 'transfer_price' => 65.00, 'sort_order' => 8],
            ['tld' => 'store', 'category' => 'new_gtld', 'register_price' => 45.00, 'renew_price' => 45.00, 'transfer_price' => 45.00, 'promo_register_price' => 9.90, 'promo_until' => '2027-01-31', 'is_featured' => true, 'sort_order' => 9],
            ['tld' => 'online', 'category' => 'new_gtld', 'register_price' => 40.00, 'renew_price' => 40.00, 'transfer_price' => 40.00, 'promo_register_price' => 4.90, 'promo_until' => '2027-01-31', 'is_featured' => true, 'sort_order' => 10],
            ['tld' => 'site', 'category' => 'new_gtld', 'register_price' => 38.00, 'renew_price' => 38.00, 'transfer_price' => 38.00, 'promo_register_price' => 3.90, 'promo_until' => '2027-01-31', 'sort_order' => 11],
        ];

        foreach ($tlds as $tld) {
            Tld::updateOrCreate(
                ['tld' => $tld['tld']],
                $tld + [
                    'currency' => config('catalog.currency', 'PEN'),
                    'min_years' => 1,
                    'max_years' => 10,
                    'requires_documents' => false,
                    'is_active' => true,
                    'is_featured' => false,
                ],
            );
        }
    }
}
