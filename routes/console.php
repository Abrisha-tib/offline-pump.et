<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('audit:reencrypt {--chunk=500 : Rows per batch} {--dry-run : Do not write changes}', function () {
    $chunk = (int) $this->option('chunk');
    $dryRun = (bool) $this->option('dry-run');

    $this->info('Re-encrypting legacy audit_logs fields: ip, user_agent, meta');
    $this->info('Chunk size: '.$chunk.($dryRun ? ' (dry-run)' : ''));

    $updated = 0;
    $scanned = 0;
    $lastId = 0;

    while (true) {
        $rows = DB::table('audit_logs')
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->limit($chunk)
            ->get(['id', 'ip', 'user_agent', 'meta']);

        if ($rows->isEmpty()) {
            break;
        }

        foreach ($rows as $row) {
            $scanned++;
            $lastId = (int) $row->id;

            $changes = [];

            // ip
            if ($row->ip !== null) {
                $ip = (string) $row->ip;
                $needsEncrypt = true;
                try {
                    Crypt::decryptString($ip);
                    $needsEncrypt = false;
                } catch (\Throwable $e) {
                }

                if ($needsEncrypt) {
                    $changes['ip'] = Crypt::encryptString($ip);
                }
            }

            // user_agent
            if ($row->user_agent !== null) {
                $ua = (string) $row->user_agent;
                $needsEncrypt = true;
                try {
                    Crypt::decryptString($ua);
                    $needsEncrypt = false;
                } catch (\Throwable $e) {
                }

                if ($needsEncrypt) {
                    $changes['user_agent'] = Crypt::encryptString($ua);
                }
            }

            // meta (encrypted JSON string)
            if ($row->meta !== null) {
                $metaRaw = (string) $row->meta;
                $needsEncrypt = true;
                $decoded = null;

                try {
                    $json = Crypt::decryptString($metaRaw);
                    $decoded = json_decode($json, true);
                    $needsEncrypt = false;
                } catch (\Throwable $e) {
                    $decoded = json_decode($metaRaw, true);
                }

                if ($needsEncrypt) {
                    if (is_array($decoded)) {
                        $changes['meta'] = Crypt::encryptString((string) json_encode($decoded));
                    } else {
                        // If legacy meta is not valid JSON, preserve it as a string in a JSON wrapper
                        $changes['meta'] = Crypt::encryptString((string) json_encode(['raw' => $metaRaw]));
                    }
                }
            }

            if (! empty($changes)) {
                $updated++;
                if (! $dryRun) {
                    DB::table('audit_logs')->where('id', $row->id)->update($changes);
                }
            }
        }
    }

    $this->info('Done. Scanned: '.$scanned.' Updated: '.$updated);
})->purpose('One-time: encrypt legacy audit_logs ip/user_agent/meta values');

// ── Billing scheduler ─────────────────────────────────────────────────────────
// Runs every hour. Finds PENDING readings that have passed their biller's
// hold window and generates bills for them automatically.
// Add to server cron: * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
use Illuminate\Support\Facades\Schedule;

Schedule::command('billing:process-pending')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/billing-scheduler.log'));
