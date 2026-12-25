<?php

namespace App\Console\Commands;

use App\Services\LiveNewsTickerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncLiveNewsTicker extends Command
{
    protected $signature = 'news:sync-live';

    protected $description = 'Fetch newest online news articles about Dr. Ifeanyi Chukwuma Odii (Anyichuks) and refresh the live ticker';

    public function handle(LiveNewsTickerService $service): int
    {
        $lock = Cache::lock('news_sync_live_lock', 540);
        if (!$lock->get()) {
            $this->info('Live news sync already running in another worker; skipping.');
            return self::SUCCESS;
        }

        try {
            $inserted = $service->syncLiveGoogleNewsToDatabase();
            $headlines = $service->getHeadlines(18, true);
            $this->info("Live news sync complete. New articles saved: {$inserted}. Active ticker headlines: " . count($headlines));
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }
}
