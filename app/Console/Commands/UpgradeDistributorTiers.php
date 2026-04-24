<?php

namespace App\Console\Commands;

use App\Models\Distributor;
use App\Models\Setting;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class UpgradeDistributorTiers extends Command
{
    protected $signature   = 'distributors:upgrade-tiers';
    protected $description = 'Automatically upgrade distributor tiers based on total spending';

    public function handle()
    {
        $this->info('Checking distributor tiers...');

      $thresholds = [
    'silver'   => Setting::get('tier_silver_threshold', 500000),
    'gold'     => Setting::get('tier_gold_threshold', 2000000),
    'platinum' => Setting::get('tier_platinum_threshold', 5000000),
];

        $upgraded = 0;

        Distributor::with('user')
            ->where('credit_status', 'active')
            ->chunk(100, function ($distributors) use ($thresholds, &$upgraded) {
                foreach ($distributors as $distributor) {
                    $currentTier = $distributor->tier;
                    $newTier     = $currentTier;
                    $totalSpent  = $distributor->total_spent;

                    // Determine new tier
                    if ($totalSpent >= $thresholds['platinum']) {
                        $newTier = 'platinum';
                    } elseif ($totalSpent >= $thresholds['gold']) {
                        $newTier = 'gold';
                    } elseif ($totalSpent >= $thresholds['silver']) {
                        $newTier = 'silver';
                    }

                    // Upgrade if needed
                    if ($newTier !== $currentTier) {
                        $tierOrder = ['bronze' => 1, 'silver' => 2, 'gold' => 3, 'platinum' => 4];

                        if ($tierOrder[$newTier] > $tierOrder[$currentTier]) {
                            $distributor->update(['tier' => $newTier]);

                            // Notify distributor
                            NotificationService::send(
                                $distributor->user_id,
                                '🎉 Tier Upgrade!',
                                "Congratulations {$distributor->user->first_name}! You have been upgraded to " . ucfirst($newTier) . " tier. You now enjoy better pricing and benefits.",
                                'tier_upgrade'
                            );

                            $this->info("Upgraded {$distributor->business_name} from {$currentTier} to {$newTier}");
                            $upgraded++;
                        }
                    }
                }
            });

        $this->info("✅ Tier upgrade complete. {$upgraded} distributor(s) upgraded.");
        return Command::SUCCESS;
    }
}