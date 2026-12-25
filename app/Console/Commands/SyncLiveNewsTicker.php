<?php

namespace App\Console\Commands;

use App\Services\LiveNewsTickerService;
use Illuminate\Console\Command;

class SyncLiveNewsTicker extends Command
{
    protected $signature = 'news:sync-live';

    protected $description = 'Fetch newest online news articles about Dr. Ifeanyi Chukwuma Odii (Anyichuks) and refresh the live ticker';

    public function handle(LiveNewsTickerService $service): int
    {
        $inserted = $service->syncLiveGoogleNewsToDatabase();
        $headlines = $service->getHeadlines(18, true);
        $this->info("Live news sync complete. New articles saved: {$inserted}. Active ticker headlines: " . count($headlines));
        return self::SUCCESS;
    }
}
