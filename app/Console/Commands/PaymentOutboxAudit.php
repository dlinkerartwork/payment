<?php

namespace App\Console\Commands;

use App\Support\PaymentEffectOutbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentOutboxAudit extends Command
{
    protected $signature = 'payment:outbox-audit';
    protected $description = 'Read-only aggregate audit of payment external effects; NEVER replay router writes';

    public function handle()
    {
        if (!Schema::hasTable('payment_effect_outbox')) {
            $this->error('Tabel outbox belum dimigrasi. Tidak ada tindakan router.');
            return 1;
        }
        $counts = PaymentEffectOutbox::counts();
        $this->line('AUDIT_OUTBOX=READ_ONLY | router_write=NO | retry=NO');
        foreach ([PaymentEffectOutbox::ROUTER, PaymentEffectOutbox::TELEGRAM] as $type) {
            foreach (['pending', 'in_progress_unverified', 'attempted_unverified', 'dispatched_unverified', 'needs_review'] as $status) {
                $this->line(strtoupper($type) . ' | ' . strtoupper($status)
                    . '=' . (int) ($counts[$type][$status] ?? 0));
            }
        }
        $this->warn('Efek IN_PROGRESS_UNVERIFIED bisa sudah menyentuh router. Semua efek eksternal belum otomatis terverifikasi. Jangan retry atau isolir otomatis.');
        return 0;
    }
}
