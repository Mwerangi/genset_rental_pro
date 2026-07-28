<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuotationDemoSeeder extends Seeder
{
    /**
     * Seed demo clients with quotations and their line items.
     */
    public function run(): void
    {
        $createdBy = User::query()->value('id');

        // ─── Client 1 ──────────────────────────────────────────────────────────
        $client1 = Client::firstOrCreate(
            ['email' => 'procurement@safaricement.co.tz'],
            [
                'company_name'       => 'Safari Cement Ltd',
                'full_name'          => 'Juma Mbwana',
                'phone'              => '+255 712 345 678',
                'tin_number'         => '123-456-789',
                'vrn'                => '40-000123-A',
                'status'             => 'active',
                'risk_level'         => 'low',
                'credit_limit'       => 50000000,
                'payment_terms_days' => 30,
                'source'             => 'manual',
                'notes'              => 'Long-term rental client for plant expansion site.',
                'created_by'         => $createdBy,
            ]
        );

        $quote1 = Quotation::create([
            'customer_name'  => $client1->full_name,
            'customer_email' => $client1->email,
            'customer_phone' => $client1->phone,
            'company_name'   => $client1->company_name,
            'client_id'      => $client1->id,
            'status'         => 'sent',
            'valid_until'    => now()->addDays(30),
            'vat_rate'       => 18,
            'is_zero_rated'  => false,
            'currency'       => 'TZS',
            'payment_terms'  => 'Net 30',
            'terms_conditions' => 'Fuel and operator not included unless stated. Rental billed per calendar day.',
            'notes'          => 'Standby power for cement plant during grid maintenance.',
            'created_by'     => $createdBy,
            'sent_at'        => now(),
        ]);

        QuotationItem::create([
            'quotation_id'  => $quote1->id,
            'item_type'     => 'genset_rental',
            'description'   => '250 kVA Diesel Generator Rental',
            'quantity'      => 2,
            'unit_price'    => 350000,
            'duration_days' => 30,
        ]);
        QuotationItem::create([
            'quotation_id' => $quote1->id,
            'item_type'    => 'delivery',
            'description'  => 'Transport & positioning of gensets on site',
            'quantity'     => 1,
            'unit_price'   => 800000,
        ]);
        QuotationItem::create([
            'quotation_id' => $quote1->id,
            'item_type'    => 'maintenance',
            'description'  => 'Scheduled servicing during rental period',
            'quantity'     => 1,
            'unit_price'   => 450000,
        ]);

        // ─── Client 2 ──────────────────────────────────────────────────────────
        $client2 = Client::firstOrCreate(
            ['email' => 'events@zanzibarresorts.com'],
            [
                'company_name'       => 'Zanzibar Beach Resorts',
                'full_name'          => 'Amina Salehe',
                'phone'              => '+255 778 900 123',
                'tin_number'         => '987-654-321',
                'status'             => 'active',
                'risk_level'         => 'medium',
                'credit_limit'       => 15000000,
                'payment_terms_days' => 15,
                'source'             => 'manual',
                'notes'              => 'Seasonal event power requirements.',
                'created_by'         => $createdBy,
            ]
        );

        $quote2 = Quotation::create([
            'customer_name'  => $client2->full_name,
            'customer_email' => $client2->email,
            'customer_phone' => $client2->phone,
            'company_name'   => $client2->company_name,
            'client_id'      => $client2->id,
            'status'         => 'draft',
            'valid_until'    => now()->addDays(14),
            'vat_rate'       => 18,
            'is_zero_rated'  => false,
            'currency'       => 'TZS',
            'payment_terms'  => 'Advance',
            'terms_conditions' => 'Payment in advance. Includes delivery and fuel for the event duration.',
            'notes'          => 'Power for 3-day beach wedding event.',
            'created_by'     => $createdBy,
        ]);

        QuotationItem::create([
            'quotation_id'  => $quote2->id,
            'item_type'     => 'genset_rental',
            'description'   => '100 kVA Silent Generator Rental',
            'quantity'      => 1,
            'unit_price'    => 200000,
            'duration_days' => 3,
        ]);
        QuotationItem::create([
            'quotation_id' => $quote2->id,
            'item_type'    => 'fuel',
            'description'  => 'Diesel fuel supply for event',
            'quantity'     => 300,
            'unit_price'   => 3200,
        ]);
        QuotationItem::create([
            'quotation_id' => $quote2->id,
            'item_type'    => 'delivery',
            'description'  => 'Delivery to island venue and collection',
            'quantity'     => 1,
            'unit_price'   => 600000,
        ]);
    }
}
