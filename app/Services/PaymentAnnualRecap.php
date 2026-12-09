<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PaymentAnnualRecap
{
    /**
     * Legacy billing-period recap, not a cash receipts report.
     * Keep one row per customer, including those with multiple subscriptions.
     * Payments remain counted even if a historical subscription was deleted.
     */
    public function build($year)
    {
        $year = (int) $year;
        if ($year < 2022 || $year > 2050) {
            throw new \InvalidArgumentException('Tahun rekap tidak valid.');
        }

        $customers = DB::table('customer')
            ->select('id', 'cust_id', 'nama', 'alias', 'alamat')
            ->orderBy('cust_id')->get();

        $subscriptions = DB::table('langganan')
            ->select('id', 'customer_id', 'harga', 'harga_pajak')
            ->get()->groupBy('customer_id');

        // billing_period applies to new invoices; the original payment_date
        // remains the only available billing-period evidence for older rows.
        $period = 'COALESCE(invoice.billing_period, DATE(invoice.payment_date))';
        $payments = DB::table('invoice')
            ->select('customer_id', 'langganan_id')
            ->selectRaw('MONTH(' . $period . ') as bulan, SUM(bayar) as total')
            ->whereRaw($period . ' >= ?', [$year . '-01-01'])
            ->whereRaw($period . ' < ?', [($year + 1) . '-01-01'])
            ->groupBy('customer_id', 'langganan_id')
            ->groupBy(DB::raw('MONTH(' . $period . ')'))
            ->get();

        $paidByCustomer = [];
        $paidBySubscription = [];
        foreach ($payments as $payment) {
            $month = (int) $payment->bulan;
            $customerId = (int) $payment->customer_id;
            $subscriptionId = (int) $payment->langganan_id;
            if (!isset($paidByCustomer[$customerId][$month])) {
                $paidByCustomer[$customerId][$month] = 0;
            }
            $paidByCustomer[$customerId][$month] += (float) $payment->total;
            $paidBySubscription[$subscriptionId][$month] = (float) $payment->total;
        }

        $totals = array_fill(1, 12, 0);
        $operational = array_fill(1, 12, 0);
        $rows = $customers->map(function ($customer) use (
            $subscriptions, $paidByCustomer, $paidBySubscription, &$totals, &$operational
        ) {
            $customerSubscriptions = $subscriptions->get($customer->id, collect());
            $customer->monthly = [];
            for ($month = 1; $month <= 12; $month++) {
                $receivedForPeriod = $paidByCustomer[$customer->id][$month] ?? 0;
                $customer->monthly[$month] = $receivedForPeriod;
                $totals[$month] += $receivedForPeriod;

                // Rp2.000 is charged at most once per customer/month.
                // Require all currently listed subscriptions to be fully paid.
                // This is a billing-period estimate, not an actual expense ledger.
                $allPaid = $customerSubscriptions->isNotEmpty();
                foreach ($customerSubscriptions as $subscription) {
                    $charge = (float) $subscription->harga + (float) $subscription->harga_pajak;
                    $paid = $paidBySubscription[$subscription->id][$month] ?? 0;
                    if ($charge <= 0 || $paid < $charge) {
                        $allPaid = false;
                        break;
                    }
                }
                if ($allPaid) {
                    $operational[$month] += 2000;
                }
            }
            return $customer;
        });

        $balance = [];
        for ($month = 1; $month <= 12; $month++) {
            $balance[$month] = $totals[$month] - $operational[$month];
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'operational' => $operational,
            'balance' => $balance,
        ];
    }
}
