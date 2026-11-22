<?php

namespace App\Console\Commands;

use App\Support\RouterResponseAudit;
use Illuminate\Console\Command;

class AuditRouterResponse extends Command
{
    protected $signature = 'router:audit-response {file : Lokasi JSON contoh respons yang disamarkan}';
    protected $description = 'Audit struktur respons RouterOS dari file lokal tanpa koneksi router atau perubahan database';

    public function handle()
    {
        $path = $this->argument('file');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('File JSON tidak ditemukan atau tidak bisa dibaca.');
            return 1;
        }
        if (filesize($path) > 1048576) {
            $this->error('File JSON terlalu besar (maksimum 1 MiB).');
            return 1;
        }
        $raw = file_get_contents($path);
        $document = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($document)) {
            $this->error('File bukan dokumen JSON object yang valid.');
            return 1;
        }

        $report = RouterResponseAudit::audit($document);
        $failed = false;
        foreach ($report as $service => $result) {
            $this->line(strtoupper($service) . ': '
                . ($result['ok'] ? 'FORMAT_OK' : 'PERLU_PERIKSA')
                . ' | jumlah_baris=' . $result['count']
                . ' | masalah=' . ($result['issues'] ? implode(',', $result['issues']) : 'TIDAK_ADA'));
            $failed = $failed || !$result['ok'];
        }
        $this->warn('Audit ini hanya memvalidasi format sampel, bukan identitas pelanggan maupun keadaan router nyata.');
        $this->warn('Tidak ada koneksi MikroTik atau perubahan database. Jangan unggah kredensial atau data pelanggan asli.');
        return $failed ? 1 : 0;
    }
}
