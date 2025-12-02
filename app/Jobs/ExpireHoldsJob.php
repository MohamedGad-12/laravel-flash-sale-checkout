<?php

namespace App\Jobs;

use App\Models\Hold;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Bus\Dispatchable;


class ExpireHoldsJob implements ShouldQueue
{
    use Dispatchable, Queueable; 

    public function handle(): void
    {
        Log::info("ExpireHoldsJob executed at " . now());
        
        $lockKey = 'jobs:expire_holds:lock';
        if (!Cache::add($lockKey, 1, now()->addSeconds(50))) {
            return;
        }

        try {
            Hold::where('status', 'active')
                ->where('expires_at', '<', now())
                ->chunkById(500, function ($holds) {
                    DB::transaction(function () use ($holds) {
                        foreach ($holds as $hold) {
                            $hold->update(['status' => 'expired']);
                            Cache::increment("product:{$hold->product_id}:available", $hold->qty);
                        }
                    });
                });
        } finally {
            Cache::forget($lockKey);
        }
    }
}
