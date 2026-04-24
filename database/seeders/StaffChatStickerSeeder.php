<?php

namespace Database\Seeders;

use App\Models\StaffChatSticker;
use Illuminate\Database\Seeder;

class StaffChatStickerSeeder extends Seeder
{
    public function run(): void
    {
        // We use emoji as stickers — free and no image upload needed
        $stickers = [
            // ── Work Pack ──────────────────────────────────────
            ['pack_name' => 'Work', 'name' => 'Thumbs Up',     'url' => '👍', 'emoji' => '👍'],
            ['pack_name' => 'Work', 'name' => 'Fire',           'url' => '🔥', 'emoji' => '🔥'],
            ['pack_name' => 'Work', 'name' => 'Rocket',         'url' => '🚀', 'emoji' => '🚀'],
            ['pack_name' => 'Work', 'name' => 'Check',          'url' => '✅', 'emoji' => '✅'],
            ['pack_name' => 'Work', 'name' => 'Eyes',           'url' => '👀', 'emoji' => '👀'],
            ['pack_name' => 'Work', 'name' => 'Clap',           'url' => '👏', 'emoji' => '👏'],
            ['pack_name' => 'Work', 'name' => 'Thinking',       'url' => '🤔', 'emoji' => '🤔'],
            ['pack_name' => 'Work', 'name' => 'Strong',         'url' => '💪', 'emoji' => '💪'],
            ['pack_name' => 'Work', 'name' => 'Chart',          'url' => '📈', 'emoji' => '📈'],
            ['pack_name' => 'Work', 'name' => 'Money',          'url' => '💰', 'emoji' => '💰'],

            // ── Emotions Pack ──────────────────────────────────
            ['pack_name' => 'Emotions', 'name' => 'Happy',      'url' => '😄', 'emoji' => '😄'],
            ['pack_name' => 'Emotions', 'name' => 'Love',       'url' => '😍', 'emoji' => '😍'],
            ['pack_name' => 'Emotions', 'name' => 'Cool',       'url' => '😎', 'emoji' => '😎'],
            ['pack_name' => 'Emotions', 'name' => 'Crying',     'url' => '😢', 'emoji' => '😢'],
            ['pack_name' => 'Emotions', 'name' => 'Angry',      'url' => '😡', 'emoji' => '😡'],
            ['pack_name' => 'Emotions', 'name' => 'Surprised',  'url' => '😲', 'emoji' => '😲'],
            ['pack_name' => 'Emotions', 'name' => 'Nervous',    'url' => '😰', 'emoji' => '😰'],
            ['pack_name' => 'Emotions', 'name' => 'LOL',        'url' => '🤣', 'emoji' => '🤣'],
            ['pack_name' => 'Emotions', 'name' => 'Heart',      'url' => '❤️', 'emoji' => '❤️'],
            ['pack_name' => 'Emotions', 'name' => 'Celebrate',  'url' => '🎉', 'emoji' => '🎉'],

            // ── Nigeria Pack ───────────────────────────────────
            ['pack_name' => 'Nigeria', 'name' => 'Naira',       'url' => '₦',  'emoji' => '₦'],
            ['pack_name' => 'Nigeria', 'name' => 'Nigeria Flag', 'url' => '🇳🇬', 'emoji' => '🇳🇬'],
            ['pack_name' => 'Nigeria', 'name' => 'Pray',        'url' => '🙏', 'emoji' => '🙏'],
            ['pack_name' => 'Nigeria', 'name' => 'OK Boss',     'url' => '🫡', 'emoji' => '🫡'],
            ['pack_name' => 'Nigeria', 'name' => 'No Wahala',   'url' => '😌', 'emoji' => '😌'],
            ['pack_name' => 'Nigeria', 'name' => 'God Abeg',    'url' => '🫶', 'emoji' => '🫶'],
            ['pack_name' => 'Nigeria', 'name' => 'Sharp Guy',   'url' => '🧠', 'emoji' => '🧠'],
            ['pack_name' => 'Nigeria', 'name' => 'Oya',         'url' => '⚡', 'emoji' => '⚡'],

            // ── Alerts Pack ────────────────────────────────────
            ['pack_name' => 'Alerts', 'name' => 'Urgent',       'url' => '🚨', 'emoji' => '🚨'],
            ['pack_name' => 'Alerts', 'name' => 'Warning',      'url' => '⚠️', 'emoji' => '⚠️'],
            ['pack_name' => 'Alerts', 'name' => 'Info',         'url' => 'ℹ️', 'emoji' => 'ℹ️'],
            ['pack_name' => 'Alerts', 'name' => 'ASAP',         'url' => '⏰', 'emoji' => '⏰'],
            ['pack_name' => 'Alerts', 'name' => 'Done',         'url' => '🎯', 'emoji' => '🎯'],
            ['pack_name' => 'Alerts', 'name' => 'Meeting',      'url' => '📅', 'emoji' => '📅'],
            ['pack_name' => 'Alerts', 'name' => 'Call Me',      'url' => '📞', 'emoji' => '📞'],
            ['pack_name' => 'Alerts', 'name' => 'Read',         'url' => '📖', 'emoji' => '📖'],
        ];

        foreach ($stickers as $sticker) {
            StaffChatSticker::firstOrCreate(
                ['pack_name' => $sticker['pack_name'], 'name' => $sticker['name']],
                $sticker
            );
        }

        $this->command->info('✅ Staff chat stickers seeded — ' . count($stickers) . ' stickers created.');
    }
}