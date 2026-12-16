<?php

namespace App\Console\Commands;

use App\Services\AlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CheckAlerts extends Command
{
    protected $signature = 'alerts:check {--date= : Tanggal acuan pemeriksaan (YYYY-MM-DD)} {--no-notify : Jangan kirim email pemberitahuan}';

    protected $description = 'Jalankan pemeriksaan peringatan atlet (lonjakan beban, penurunan skor, penilaian belum diisi)';

    public function handle(AlertService $alertService): int
    {
        $dateOption = $this->option('date');
        $date = null;

        if ($dateOption !== null && $dateOption !== '') {
            if (! is_string($dateOption) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOption)) {
                $this->error('Format opsi --date harus YYYY-MM-DD.');

                return self::INVALID;
            }

            try {
                $parsed = Carbon::createFromFormat('!Y-m-d', $dateOption);

                if ($parsed === false || $parsed->format('Y-m-d') !== $dateOption) {
                    throw new \InvalidArgumentException('Tanggal tidak valid.');
                }

                $date = $parsed;
            } catch (\Throwable) {
                $this->error('Tanggal pada opsi --date tidak valid.');

                return self::INVALID;
            }
        }

        $notify = ! $this->option('no-notify');

        $created = $alertService->generateAll($date, $notify);

        $this->info("Pemeriksaan selesai. {$created} peringatan baru dibuat.");

        return self::SUCCESS;
    }
}
