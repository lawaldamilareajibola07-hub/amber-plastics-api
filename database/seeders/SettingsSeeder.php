<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [

            // ── TIER THRESHOLDS ────────────────────────────────
            [
                'key'         => 'tier_silver_threshold',
                'value'       => '500000',
                'type'        => 'integer',
                'group'       => 'tiers',
                'label'       => 'Silver Tier Threshold (₦)',
                'description' => 'Minimum total spending to qualify for Silver tier',
            ],
            [
                'key'         => 'tier_gold_threshold',
                'value'       => '2000000',
                'type'        => 'integer',
                'group'       => 'tiers',
                'label'       => 'Gold Tier Threshold (₦)',
                'description' => 'Minimum total spending to qualify for Gold tier',
            ],
            [
                'key'         => 'tier_platinum_threshold',
                'value'       => '5000000',
                'type'        => 'integer',
                'group'       => 'tiers',
                'label'       => 'Platinum Tier Threshold (₦)',
                'description' => 'Minimum total spending to qualify for Platinum tier',
            ],

            // ── CREDIT SETTINGS ────────────────────────────────
            [
                'key'         => 'credit_due_days_silver',
                'value'       => '30',
                'type'        => 'integer',
                'group'       => 'credit',
                'label'       => 'Credit Due Days (Silver)',
                'description' => 'Number of days Silver distributors have to repay credit',
            ],
            [
                'key'         => 'credit_due_days_gold',
                'value'       => '45',
                'type'        => 'integer',
                'group'       => 'credit',
                'label'       => 'Credit Due Days (Gold)',
                'description' => 'Number of days Gold distributors have to repay credit',
            ],
            [
                'key'         => 'credit_due_days_platinum',
                'value'       => '60',
                'type'        => 'integer',
                'group'       => 'credit',
                'label'       => 'Credit Due Days (Platinum)',
                'description' => 'Number of days Platinum distributors have to repay credit',
            ],

            // ── TAX & FEES ─────────────────────────────────────
            [
                'key'         => 'vat_rate',
                'value'       => '7.5',
                'type'        => 'float',
                'group'       => 'financial',
                'label'       => 'VAT Rate (%)',
                'description' => 'VAT percentage applied to all orders',
            ],
            [
                'key'         => 'default_delivery_fee',
                'value'       => '15000',
                'type'        => 'integer',
                'group'       => 'financial',
                'label'       => 'Default Delivery Fee (₦)',
                'description' => 'Default delivery fee for states not in the list',
            ],

            // ── ANNIVERSARY DISCOUNTS ──────────────────────────
            [
                'key'         => 'anniversary_1yr_discount',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '1 Year Anniversary Discount (%)',
                'description' => 'Discount percentage for 1 year anniversary reward',
            ],
            [
                'key'         => 'anniversary_2yr_discount',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '2 Year Anniversary Discount (%)',
                'description' => 'Discount percentage for 2 year anniversary reward',
            ],
            [
                'key'         => 'anniversary_3yr_discount',
                'value'       => '12',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '3 Year Anniversary Discount (%)',
                'description' => 'Discount percentage for 3 year anniversary reward',
            ],
            [
                'key'         => 'anniversary_5yr_discount',
                'value'       => '15',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '5 Year Anniversary Discount (%)',
                'description' => 'Discount percentage for 5 year anniversary reward',
            ],
            [
                'key'         => 'anniversary_10yr_discount',
                'value'       => '15',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '10 Year Anniversary Discount (%)',
                'description' => 'Discount percentage for 10 year anniversary reward',
            ],

            // ── ORDER MILESTONE DISCOUNTS ──────────────────────
            [
                'key'         => 'milestone_10_orders_discount',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '10 Orders Milestone Discount (%)',
                'description' => 'Discount for reaching 10 orders milestone',
            ],
            [
                'key'         => 'milestone_50_orders_discount',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '50 Orders Milestone Discount (%)',
                'description' => 'Discount for reaching 50 orders milestone',
            ],
            [
                'key'         => 'milestone_100_orders_discount',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '100 Orders Milestone Discount (%)',
                'description' => 'Discount for reaching 100 orders milestone',
            ],
            [
                'key'         => 'milestone_500_orders_discount',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '500 Orders Milestone Discount (%)',
                'description' => 'Discount for reaching 500 orders milestone',
            ],

            // ── SPENDING MILESTONE DISCOUNTS ───────────────────
            [
                'key'         => 'milestone_1m_spending_discount',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '₦1M Spending Milestone Discount (%)',
                'description' => 'Discount for reaching ₦1 Million spending milestone',
            ],
            [
                'key'         => 'milestone_5m_spending_discount',
                'value'       => '8',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '₦5M Spending Milestone Discount (%)',
                'description' => 'Discount for reaching ₦5 Million spending milestone',
            ],
            [
                'key'         => 'milestone_10m_spending_discount',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'rewards',
                'label'       => '₦10M Spending Milestone Discount (%)',
                'description' => 'Discount for reaching ₦10 Million spending milestone',
            ],

            // ── GENERAL ────────────────────────────────────────
            [
                'key'         => 'low_stock_threshold',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'general',
                'label'       => 'Low Stock Alert Threshold',
                'description' => 'Send low stock alert when product quantity falls below this number',
            ],
            [
                'key'         => 'company_name',
                'value'       => 'Amber Plastics Ltd',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Company Name',
                'description' => 'Company name used in invoices and notifications',
            ],
            [
                'key'         => 'company_address',
                'value'       => '14 Industrial Layout, Ogba, Lagos, Nigeria',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Company Address',
                'description' => 'Company address used in invoices',
            ],
            [
                'key'         => 'company_phone',
                'value'       => '+234 801 234 5678',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Company Phone',
                'description' => 'Company phone used in invoices and notifications',
            ],
            [
                'key'         => 'company_email',
                'value'       => 'sales@amberplastics.ng',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Company Email',
                'description' => 'Company email used in invoices and notifications',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        $this->command->info('✅ Settings seeded successfully. ' . count($settings) . ' settings created.');
    }
}