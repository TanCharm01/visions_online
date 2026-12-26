<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Logger;
use Monolog\LogRecord;

/**
 * The security log as rows in security_events, for hosts that keep no files (Vercel).
 * Chosen with SECURITY_LOG_DRIVER=database. A failed write is reported to the normal log
 * and never stops the visitor's request.
 */
class DatabaseSecurityLog
{
    public function __invoke(array $config): Logger
    {
        return new Logger('security', [new class extends AbstractProcessingHandler
        {
            protected function write(LogRecord $record): void
            {
                $row = [
                    'action' => mb_substr($record->message, 0, 100),
                    'outcome' => $record->context['outcome'] ?? null,
                    'user_id' => $record->context['user_id'] ?? null,
                    'ip' => $record->context['ip'] ?? null,
                    'details' => json_encode($record->context, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR),
                    'created_at' => now(),
                ];

                try {
                    // The nested transaction keeps a failure here from undoing the caller's own work.
                    DB::transaction(fn () => DB::table('security_events')->insert($row));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }]);
    }
}
