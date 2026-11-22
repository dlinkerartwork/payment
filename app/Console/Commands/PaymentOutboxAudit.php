<?php

namespace App\Console\Commands;

use App\Support\PaymentEffectOutbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentOutboxAudit extends Command
{
    protected $signature = 'payment:outbox-audit {--older-than-minutes=30 : Ambang umur pekerjaan untuk review, 1-525600 menit}';
    protected $description = 'Read-only aggregate audit of payment external effects; NEVER replay router writes';

    public function handle()
    {
        if (!Schema::hasTable('payment_effect_outbox')) {
            $this->error('Tabel outbox belum dimigrasi. Tidak ada tindakan router.');
            $this->line('Periksa php artisan migrate:status pada koneksi saat ini.');
            $this->warn('Jangan jalankan migrasi pada production; gunakan hanya database staging terisolasi setelah koneksinya diverifikasi.');
            return 1;
        }
        $rawMinutes = (string) $this->option('older-than-minutes');
        if (!preg_match('/^[1-9][0-9]*$/D', $rawMinutes)
            || strlen($rawMinutes) > 6 || (int) $rawMinutes > 525600) {
            $this->error('Ambang umur harus berupa bilangan bulat 1-525600 menit. Audit dibatalkan.');
            return 1;
        }
        $minutes = (int) $rawMinutes;
        $counts = PaymentEffectOutbox::counts();
        $aged = PaymentEffectOutbox::olderThanMinutesCounts($minutes);
        $this->line('AUDIT_OUTBOX=READ_ONLY | router_write=NO | retry=NO');
        foreach ([PaymentEffectOutbox::ROUTER, PaymentEffectOutbox::TELEGRAM] as $type) {
            foreach (['pending', 'in_progress_unverified', 'attempted_unverified', 'dispatched_unverified', 'needs_review'] as $status) {
                $this->line(strtoupper($type) . ' | ' . strtoupper($status)
                    . '=' . (int) ($counts[$type][$status] ?? 0));
            }
        }
        $this->line('BATAS_UMUR_REVIEW_MENIT=' . $minutes);
        $reviewTotal = 0;
        foreach ([PaymentEffectOutbox::ROUTER, PaymentEffectOutbox::TELEGRAM] as $type) {
            foreach (['pending', 'in_progress_unverified', 'attempted_unverified', 'dispatched_unverified', 'needs_review'] as $status) {
                $value = (int) ($aged[$type][$status] ?? 0);
                $reviewTotal += $value;
                $this->line('LEBIH_TUA | ' . strtoupper($type) . ' | '
                    . strtoupper($status) . '=' . $value);
            }
        }
        $this->line('JUMLAH_REVIEW_MANUAL=' . $reviewTotal);
        if ($reviewTotal > 0) {
            $this->warn('Ada pekerjaan lama belum terverifikasi; perlu pemeriksaan manual, BUKAN retry otomatis.');
        }
        $this->warn('Efek IN_PROGRESS_UNVERIFIED bisa sudah menyentuh router. Semua efek eksternal belum otomatis terverifikasi. Jangan retry atau isolir otomatis.');
        return 0;
    }
}
