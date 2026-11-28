<?php

use App\Support\LegacyContent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('club:upgrade-content', function () {
    LegacyContent::upgradeRichText();
    $changed = LegacyContent::importSeedMedia();
    $this->info("Rich text back-filled; {$changed} image paths moved to the backend.");
})->purpose('Idempotent: fill rich-text columns and move seed images to the public disk');
