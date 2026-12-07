<?php

namespace App\Services\Magang\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Jalankan operasi dalam satu transaksi; email/event hanya dikirim setelah commit berhasil.
 */
trait RunsAfterCommit
{
    /** @var list<callable> */
    protected array $afterCommitCallbacks = [];

    protected function afterCommit(callable $callback): void
    {
        $this->afterCommitCallbacks[] = $callback;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function transaction(callable $callback, string $logMessage, array $context = []): mixed
    {
        $this->afterCommitCallbacks = [];

        try {
            $result = DB::transaction($callback);
        } catch (Throwable $e) {
            $this->afterCommitCallbacks = [];

            throw $e;
        }

        $callbacks = $this->afterCommitCallbacks;
        $this->afterCommitCallbacks = [];

        foreach ($callbacks as $afterCommit) {
            try {
                $afterCommit();
            } catch (Throwable $e) {
                report($e);
            }
        }

        Log::info($logMessage, array_merge($context, [
            'id' => $result instanceof Model ? $result->getKey() : null,
            'user_id' => Auth::id(),
        ]));

        return $result instanceof Model ? $result->refresh() : $result;
    }
}
