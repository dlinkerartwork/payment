<?php

namespace App\Console\Commands;

use App\Support\RouterCommentIdentityAudit;
use Illuminate\Console\Command;

class AuditRouterComments extends Command
{
    protected $signature = 'router:audit-comments {file : JSON lokal berisi respons router dan target cust_id}';
    protected $description = 'Periksa kecocokan token cust_id dalam komentar router secara offline tanpa menampilkan ID pelanggan';

    public function handle()
    {
        $path = (string) $this->argument('file');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('File JSON tidak ditemukan atau tidak dapat dibaca.');
            return 1;
        }
        if (filesize($path) > 1048576) {
            $this->error('File JSON melebihi batas 1 MiB.');
            return 1;
        }
        $document = json_decode(file_get_contents($path), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($document)) {
            $this->error('JSON tidak valid.');
            return 1;
        }

        $report = RouterCommentIdentityAudit::audit($document);
        $failed = false;
        $crossService = $report['cross_service'];
        unset($report['cross_service']);
        foreach ($report as $service => $item) {
            $counts = $item['counts'];
            $this->line(strtoupper($service)
                . ' | target=' . $item['targets']
                . ' | unik_cocok=' . $counts['ok']
                . ' | hilang=' . $counts['missing']
                . ' | ambigu=' . $counts['ambiguous']
                . ' | data_invalid=' . $counts['invalid']
                . ' | target_ganda=' . $counts['shared_target']
                . ' | hasil=' . ($item['valid'] ? 'LOLOS_FORMAT' : 'PERLU_PERIKSA'));
            $failed = $failed || !$item['valid'];
        }
        $this->line('LINTAS_LAYANAN | cust_id_berulang='
            . $crossService['counts']['id_lintas_layanan']
            . ' | target_terdampak=' . $crossService['counts']['target_terdampak']
            . ' | hasil=' . ($crossService['valid'] ? 'TIDAK_ADA' : 'PERLU_REVIEW'));
        $failed = $failed || !$crossService['valid'];
        $this->warn('Hanya pemeriksaan file lokal. LOLOS_FORMAT bukan persetujuan untuk menjalankan --apply.');
        $this->warn('Jangan bagikan file sumber: komentar dan cust_id asli mungkin mengandung data pribadi.');
        return $failed ? 1 : 0;
    }
}
