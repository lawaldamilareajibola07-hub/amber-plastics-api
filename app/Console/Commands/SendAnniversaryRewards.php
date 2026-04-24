<?php

namespace App\Console\Commands;

use App\Models\Discount;
use App\Models\Distributor;
use App\Models\Setting;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendAnniversaryRewards extends Command
{
    protected $signature   = 'distributors:anniversary-rewards';
    protected $description = 'Send anniversary rewards and milestone bonuses to distributors';

    public function handle()
    {
        $this->info('Checking anniversaries and milestones...');
        $rewarded = 0;

        // ── 1. Anniversary rewards ────────────────────────────
        $anniversaryConfig = [
            1  => Setting::get('anniversary_1yr_discount', 10),
            2  => Setting::get('anniversary_2yr_discount', 10),
            3  => Setting::get('anniversary_3yr_discount', 12),
            5  => Setting::get('anniversary_5yr_discount', 15),
            10 => Setting::get('anniversary_10yr_discount', 15),
        ];

        $ordinals = [1 => '1st', 2 => '2nd', 3 => '3rd', 5 => '5th', 10 => '10th'];

        foreach ($anniversaryConfig as $years => $discountPercent) {
            // FIX #2: Query distributor's own created_at (not the user relationship)
            $distributors = Distributor::with('user')
                ->whereDate('created_at', now()->subYears($years)->toDateString())
                ->get();

            foreach ($distributors as $distributor) {
                $business = $distributor->business_name;

                // FIX #4: Skip if this anniversary reward was already sent today
                $alreadyRewarded = Discount::where('name', 'like', "%{$years} Year Anniversary%{$business}%")
                    ->whereDate('created_at', today())
                    ->exists();

                if ($alreadyRewarded) {
                    $this->info("Skipped duplicate anniversary reward for {$business} ({$years} year)");
                    continue;
                }

                $code    = 'ANNIV' . $years . 'YR' . strtoupper(Str::random(4));
                $ordinal = $ordinals[$years] ?? $years . 'th';

                Discount::create([
                    'name'           => "{$years} Year Anniversary Reward — {$business}",
                    'code'           => $code,
                    'type'           => 'percentage',
                    'value'          => $discountPercent,
                    'minimum_order'  => 50000,
                    'usage_limit'    => 3,
                    'per_user_limit' => 3,
                    'expires_at'     => now()->addDays(30),
                ]);

                $message = match ($years) {
                    1       => "🎂 Happy {$ordinal} Anniversary, {$business}! Thank you for 1 wonderful year with Amber Plastics. As our valued distributor, use code {$code} to enjoy {$discountPercent}% off your next 3 orders. Valid for 30 days. We look forward to many more years of partnership!",
                    2       => "🎂 Happy {$ordinal} Anniversary, {$business}! Two years of trust and partnership — thank you! Use code {$code} for {$discountPercent}% off your next 3 orders. Valid for 30 days.",
                    3       => "🎂 Happy {$ordinal} Anniversary, {$business}! Three years of excellence together. Use code {$code} for {$discountPercent}% off your next 3 orders. Valid for 30 days. You are one of our most valued partners.",
                    5       => "🎂 Happy {$ordinal} Anniversary, {$business}! Five years of outstanding partnership — you are a pillar of the Amber Plastics family! Use code {$code} for {$discountPercent}% off your next 3 orders. Valid for 30 days.",
                    10      => "🎂 Happy {$ordinal} Anniversary, {$business}! A decade of loyalty and partnership — this is truly special! As one of our longest-standing distributors, use code {$code} for {$discountPercent}% off your next 3 orders. Valid for 30 days. From all of us at Amber Plastics — thank you!",
                    default => "🎂 Happy {$ordinal} Anniversary, {$business}! Use code {$code} for {$discountPercent}% off your next 3 orders.",
                };

                NotificationService::send(
                    $distributor->user_id,
                    "🎂 Happy {$ordinal} Anniversary, {$business}!",
                    $message,
                    'anniversary',
                    null,
                    null,
                    true,           // is_popup = true
                    'anniversary',  // popup_type
                    [               // popup_data
                        'years'          => $years,
                        'discount_code'  => $code,
                        'discount_value' => $discountPercent,
                        'business_name'  => $business,
                        'expires_at'     => now()->addDays(30)->format('M d, Y'),
                    ]
                );

                $this->info("Anniversary reward sent to {$business} ({$years} year)");
                $rewarded++;
            }
        }

        // ── 2. Order milestones ───────────────────────────────
        $orderMilestones = [
            10  => Setting::get('milestone_10_orders_discount', 5),
            50  => Setting::get('milestone_50_orders_discount', 5),
            100 => Setting::get('milestone_100_orders_discount', 10),
            500 => Setting::get('milestone_500_orders_discount', 10),
        ];

        $milestoneMessages = [
            10  => 'Congratulations',
            50  => 'Amazing',
            100 => 'Outstanding',
            500 => 'Legendary',
        ];

        foreach ($orderMilestones as $milestone => $discountPercent) {
            $distributors = Distributor::with('user')
                ->where('total_orders', $milestone)
                ->get();

            foreach ($distributors as $distributor) {
                $business = $distributor->business_name;

                // FIX #4: Skip if this order milestone reward was already sent today
                $alreadyRewarded = Discount::where('name', 'like', "%{$milestone} Orders Milestone%{$business}%")
                    ->whereDate('created_at', today())
                    ->exists();

                if ($alreadyRewarded) {
                    $this->info("Skipped duplicate order milestone reward for {$business} ({$milestone} orders)");
                    continue;
                }

                $code   = 'MILE' . $milestone . strtoupper(Str::random(4));
                $prefix = $milestoneMessages[$milestone] ?? 'Congratulations';

                Discount::create([
                    'name'           => "{$milestone} Orders Milestone — {$business}",
                    'code'           => $code,
                    'type'           => 'percentage',
                    'value'          => $discountPercent,
                    'minimum_order'  => 30000,
                    'usage_limit'    => 2,
                    'per_user_limit' => 2,
                    'expires_at'     => now()->addDays(14),
                ]);

                NotificationService::send(
                    $distributor->user_id,
                    "🏆 {$milestone} Orders Milestone, {$business}!",
                    "🏆 {$prefix}, {$business}! You have placed your {$milestone}th order with Amber Plastics. Thank you for your incredible loyalty. Use code {$code} for {$discountPercent}% off your next 2 orders. Valid for 14 days. We are proud to have {$business} as a partner!",
                    'milestone',
                    null,
                    null,
                    true,        // is_popup = true
                    'milestone', // popup_type
                    [            // popup_data
                        'milestone'      => $milestone,
                        'discount_code'  => $code,
                        'discount_value' => $discountPercent,
                        'business_name'  => $business,
                        'expires_at'     => now()->addDays(14)->format('M d, Y'),
                    ]
                );

                $this->info("Order milestone reward sent to {$business} ({$milestone} orders)");
                $rewarded++;
            }
        }

        // ── 3. Spending milestones ────────────────────────────
        $spendingMilestones = [
            1000000  => [
                'discount' => Setting::get('milestone_1m_spending_discount', 5),
                'label'    => '₦1 Million',
                'prefix'   => 'Thank you',
                'next'     => 5000000,
            ],
            5000000  => [
                'discount' => Setting::get('milestone_5m_spending_discount', 8),
                'label'    => '₦5 Million',
                'prefix'   => 'Incredible',
                'next'     => 10000000,
            ],
            10000000 => [
                'discount' => Setting::get('milestone_10m_spending_discount', 10),
                'label'    => '₦10 Million',
                'prefix'   => 'Extraordinary',
                'next'     => PHP_INT_MAX, // No upper bound for the highest tier
            ],
        ];

        foreach ($spendingMilestones as $amount => $reward) {
            // FIX #3: Use >= $amount and < next tier to correctly capture all distributors
            // at this milestone level without capping at +99,999
            $distributors = Distributor::with('user')
                ->where('total_spent', '>=', $amount)
                ->where('total_spent', '<', $reward['next'])
                ->get();

            foreach ($distributors as $distributor) {
                $business = $distributor->business_name;

                // FIX #4: Skip if this spending milestone reward was already sent today
                $alreadyRewarded = Discount::where('name', 'like', "%{$reward['label']} Spending Milestone%{$business}%")
                    ->whereDate('created_at', today())
                    ->exists();

                if ($alreadyRewarded) {
                    $this->info("Skipped duplicate spending milestone reward for {$business} ({$reward['label']})");
                    continue;
                }

                $code = 'SPEND' . strtoupper(Str::random(6));

                Discount::create([
                    'name'           => "{$reward['label']} Spending Milestone — {$business}",
                    'code'           => $code,
                    'type'           => 'percentage',
                    'value'          => $reward['discount'],
                    'minimum_order'  => 50000,
                    'usage_limit'    => 2,
                    'per_user_limit' => 2,
                    'expires_at'     => now()->addDays(14),
                ]);

                NotificationService::send(
                    $distributor->user_id,
                    "💰 {$reward['label']} Milestone, {$business}!",
                    "💰 {$reward['prefix']}, {$business}! You have spent {$reward['label']} with Amber Plastics — you are among our most valued distributors! Use code {$code} for {$reward['discount']}% off your next 2 orders. Valid for 14 days. From all of us at Amber Plastics — thank you for your outstanding partnership!",
                    'spending_milestone'
                );

                $this->info("Spending milestone reward sent to {$business} ({$reward['label']})");
                $rewarded++;
            }
        }

        $this->info("✅ Anniversary and milestone rewards complete. {$rewarded} reward(s) sent.");

        return Command::SUCCESS;
    } // end handle()

} // end class SendAnniversaryRewards