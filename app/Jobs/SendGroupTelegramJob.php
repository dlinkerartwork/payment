<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Invoice;

class SendGroupTelegramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $id;
    public function __construct($id)
    {
        $this->id = $id;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
      $invoice = Invoice::with('customer')->find($this->id);
      if (!$invoice || !$invoice->customer) {
        return;
      }
      $msg = "Pembayaran: ".$invoice->customer->cust_id." - ".$invoice->customer->nama." - ".$invoice->nama_layanan." - ".$invoice->bayar;
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_URL, "https://api.telegram.org/bot".env("TOKEN_TELEGRAM","")."/sendMessage");
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
      curl_setopt($ch, CURLOPT_POST, 1);
      curl_setopt($ch, CURLOPT_POSTFIELDS, "chat_id=".env("CHAT_ID_TELEGRAM","")."&disable_web_page_preview=1&text=".$msg);

      $headers = array();
      $headers[] = 'Content-Type: application/x-www-form-urlencoded';
      curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

      $result = curl_exec($ch);
      if (curl_errno($ch)) {
          echo 'Error:' . curl_error($ch);
      }
      curl_close($ch);
    }
}
