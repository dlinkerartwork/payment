<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Records payment side-effect intentions in the SAME database transaction
 * as their invoice. No payload, customer ID, password or username is stored.
 * No method here may connect to a router or automatically retry an effect.
 */
class PaymentEffectOutbox
{
    const ROUTER = 'router_activate';
    const TELEGRAM = 'telegram_notice';

    public static function record($submissionKey, $type, $targetId)
    {
        if (!is_string($submissionKey)
            || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $submissionKey)
            || !in_array($type, [self::ROUTER, self::TELEGRAM], true)
            || !in_array(gettype($targetId), ['integer', 'string'], true)
            || preg_match('/^[1-9][0-9]*$/D', (string) $targetId) !== 1
            || (string) (int) $targetId !== (string) $targetId
            || DB::transactionLevel() < 1) {
            throw new \InvalidArgumentException('Invalid transactional outbox entry');
        }

        // Unique constraint prevents two attempts for one logical target
        // during a single submission, including repeated prepaid periods.
        return DB::table('payment_effect_outbox')->insertOrIgnore([
            'submission_key' => $submissionKey,
            'effect_type' => $type,
            'target_id' => (int) $targetId,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }

    public static function mark($submissionKey, $type, $targetId, $status)
    {
        if (!in_array($status, ['attempted_unverified', 'dispatched_unverified', 'needs_review'], true)) {
            throw new \InvalidArgumentException('Invalid outbox status');
        }
        // Never mark an item that was already attempted. Pending entries
        // require manual investigation, NOT automatic replay.
        return DB::table('payment_effect_outbox')
            ->where('submission_key', $submissionKey)
            ->where('effect_type', $type)
            ->where('target_id', $targetId)
            ->where('status', 'pending')
            ->update(['status' => $status, 'attempted_at' => now(), 'updated_at' => now()]) === 1;
    }

    public static function counts()
    {
        $rows = DB::table('payment_effect_outbox')
            ->select('effect_type', 'status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('effect_type', 'status')
            ->get();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row->effect_type][$row->status] = (int) $row->aggregate;
        }
        return $counts;
    }
}
