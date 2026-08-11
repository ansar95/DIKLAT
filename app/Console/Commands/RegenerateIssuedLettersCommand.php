<?php

namespace App\Console\Commands;

use App\Models\IssuedLetter;
use App\Services\Approval\LetterIssuanceService;
use Illuminate\Console\Command;

class RegenerateIssuedLettersCommand extends Command
{
    protected $signature = 'letters:regenerate
                            {letter? : ID atau nomor surat (kosongkan untuk semua)}
                            {--all : Generate ulang semua surat terbit}';

    protected $description = 'Generate ulang PDF surat izin terbit dengan template format terbaru (nomor & QR tetap).';

    public function handle(LetterIssuanceService $issuanceService): int
    {
        $query = IssuedLetter::query()->orderBy('issued_at');

        if ($this->argument('letter')) {
            $key = (string) $this->argument('letter');
            $query->where(function ($builder) use ($key) {
                $builder->where('id', $key)->orWhere('letter_number', $key);
            });
        } elseif (! $this->option('all')) {
            $this->error('Berikan nomor/ID surat, atau gunakan --all.');

            return self::FAILURE;
        }

        $letters = $query->get();

        if ($letters->isEmpty()) {
            $this->warn('Tidak ada surat yang cocok.');

            return self::SUCCESS;
        }

        $this->info('Mengenerate ulang '.$letters->count().' surat...');

        $ok = 0;
        foreach ($letters as $letter) {
            try {
                $issuanceService->regenerate($letter);
                $this->line('OK  '.$letter->letter_number);
                $ok++;
            } catch (\Throwable $e) {
                $this->error('FAIL '.$letter->letter_number.' — '.$e->getMessage());
            }
        }

        $this->info("Selesai: {$ok}/{$letters->count()} berhasil.");

        return $ok === $letters->count() ? self::SUCCESS : self::FAILURE;
    }
}
