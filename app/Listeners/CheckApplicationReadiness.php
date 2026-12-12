<?php

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CheckApplicationReadiness
{
    public function handle(DiagnosingHealth $event): void
    {
        DB::select('select 1');

        $cacheKey = 'readiness-check:'.Str::uuid();
        $cacheValue = Str::uuid()->toString();

        try {
            if (! Cache::put($cacheKey, $cacheValue, 10) || Cache::get($cacheKey) !== $cacheValue) {
                throw new RuntimeException('The configured cache failed its readiness check.');
            }
        } finally {
            Cache::forget($cacheKey);
        }

        Queue::connection()->size();

        $disk = Storage::disk(config('filesystems.default'));
        $path = 'health-checks/'.Str::uuid().'.txt';
        $storageValue = Str::uuid()->toString();

        try {
            if (! $disk->put($path, $storageValue) || $disk->get($path) !== $storageValue) {
                throw new RuntimeException('The configured filesystem failed its readiness check.');
            }
        } finally {
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('The filesystem readiness probe could not be removed.');
            }
        }
    }
}
