<?php

namespace App\Console\Commands;

use App\Support\RouterResponseSanitizer;
use Illuminate\Console\Command;

class SanitizeRouterResponse extends Command
{
    protected $signature = 'router:sanitize-response {input : File JSON lokal asli} {output : File JSON hasil sanitasi baru}';
    protected $description = 'Sanitasi contoh RouterOS lokal tanpa membuka koneksi router atau database';

    public function handle()
    {
        $input = (string) $this->argument('input');
        $output = (string) $this->argument('output');

        if (!is_file($input) || !is_readable($input)) {
            $this->error('File masukan tidak ditemukan atau tidak bisa dibaca.');
            return 1;
        }
        if (filesize($input) > 1048576) {
            $this->error('File masukan lebih dari 1 MiB.');
            return 1;
        }
        if (file_exists($output) || realpath($input) === realpath($output)) {
            $this->error('File tujuan sudah ada. Pilih nama file baru agar data tidak tertimpa.');
            return 1;
        }

        $document = json_decode(file_get_contents($input), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($document)) {
            $this->error('Masukan bukan JSON object yang valid.');
            return 1;
        }

        $clean = RouterResponseSanitizer::sanitize($document);
        $serialized = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($serialized === false) {
            $this->error('Gagal memformat JSON hasil sanitasi.');
            return 1;
        }

        // Exclusive create: no overwrite, including concurrent attempts.
        $stream = @fopen($output, 'x');
        if ($stream === false) {
            $this->error('Tidak bisa membuat file tujuan baru.');
            return 1;
        }
        @chmod($output, 0600);
        $success = fwrite($stream, $serialized . PHP_EOL);
        fclose($stream);
        if ($success === false || $success !== strlen($serialized . PHP_EOL)) {
            @unlink($output);
            $this->error('Gagal menulis seluruh JSON hasil sanitasi.');
            return 1;
        }

        $this->info('File sampel sintetis berhasil dibuat. Tidak ada akses router atau database.');
        $this->warn('Komentar sengaja diganti total. Format komentar asli dan kecocokan ID harus diperiksa secara lokal.');
        $this->warn('Periksa isi file keluaran sebelum membagikan. Jangan pernah membagikan file sumber.');
        return 0;
    }
}
