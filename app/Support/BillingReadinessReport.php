<?php

namespace App\Support;

/**
 * Advisory offline report only: no database, router, or execution permissions.
 * Even a clean synthetic report must NEVER authorize automated isolation.
 */
class BillingReadinessReport
{
    public static function evaluate($summary)
    {
        $issues = [];
        if (!is_array($summary)) {
            return self::result(['INPUT_TIDAK_VALID']);
        }

        $billing = isset($summary['billing']) ? $summary['billing'] : null;
        $period = is_array($billing) && isset($billing['period']) ? $billing['period'] : null;
        if (!is_string($period) || !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D', $period)) {
            $issues[] = 'PERIODE_TIDAK_VALID';
        }
        $counts = ['candidates', 'uncertain', 'invalid', 'missing_router_data', 'shared_cust_id'];
        foreach ($counts as $key) {
            if (!is_array($billing) || !array_key_exists($key, $billing)
                || !is_int($billing[$key]) || $billing[$key] < 0) {
                $issues[] = 'BILLING_' . strtoupper($key) . '_TIDAK_VALID';
            }
        }
        if (is_array($billing) && isset($billing['uncertain']) && is_int($billing['uncertain'])
            && $billing['uncertain'] > 0) {
            $issues[] = 'HISTORIS_KAS_BELUM_PASTI';
        }
        foreach (['invalid', 'missing_router_data', 'shared_cust_id'] as $key) {
            if (is_array($billing) && isset($billing[$key]) && is_int($billing[$key])
                && $billing[$key] > 0) {
                $issues[] = 'TARGET_BILLING_PERLU_REVIEW';
                break;
            }
        }

        $structure = isset($summary['router_structure']) ? $summary['router_structure'] : null;
        foreach (['ftth', 'pppoe', 'binding', 'userman'] as $service) {
            $item = is_array($structure) && isset($structure[$service])
                ? $structure[$service] : null;
            if (!is_array($item) || !isset($item['ok']) || $item['ok'] !== true
                || !isset($item['count']) || !is_int($item['count'])
                || $item['count'] < 1) {
                $issues[] = 'STRUKTUR_' . strtoupper($service) . '_BELUM_VALID';
            }
        }

        $identity = isset($summary['router_identity']) ? $summary['router_identity'] : null;
        foreach (['ftth', 'pppoe', 'binding'] as $service) {
            $item = is_array($identity) && isset($identity[$service])
                ? $identity[$service] : null;
            $counts = is_array($item) && isset($item['counts']) ? $item['counts'] : null;
            if (!is_array($item) || !isset($item['valid']) || $item['valid'] !== true
                || !isset($item['targets']) || !is_int($item['targets'])
                || $item['targets'] < 1
                || !is_array($counts) || !isset($counts['ok'])
                || !is_int($counts['ok']) || $counts['ok'] !== $item['targets']) {
                $issues[] = 'IDENTITAS_' . strtoupper($service) . '_BELUM_VALID';
            }
        }
        $cross = is_array($identity) && isset($identity['cross_service'])
            ? $identity['cross_service'] : null;
        if (!is_array($cross) || !isset($cross['valid']) || $cross['valid'] !== true
            || !isset($cross['counts']['id_lintas_layanan'])
            || $cross['counts']['id_lintas_layanan'] !== 0) {
            $issues[] = 'IDENTITAS_LINTAS_LAYANAN_PERLU_REVIEW';
        }

        // Offline target reconciliation is also advisory. A matching manifest
        // does not prove router ownership or approval to isolate.
        $reconciliation = isset($summary['target_reconciliation'])
            ? $summary['target_reconciliation'] : null;
        $overall = is_array($reconciliation) && isset($reconciliation['overall'])
            ? $reconciliation['overall'] : null;
        $sum = 0;
        foreach (['ftth', 'pppoe', 'binding', 'userman'] as $service) {
            $item = is_array($reconciliation) && isset($reconciliation[$service])
                ? $reconciliation[$service] : null;
            $c = is_array($item) && isset($item['counts']) ? $item['counts'] : null;
            if (!is_array($item) || !array_key_exists('valid', $item) || $item['valid'] !== true
                || !is_array($c) || !self::cleanReconciliationCounts($c)
                || (array_key_exists('error', $item) && $item['error'] !== null)) {
                $issues[] = 'REKONSILIASI_' . strtoupper($service) . '_PERLU_REVIEW';
            } else {
                $sum += $c['billing'];
            }
        }
        if (!is_array($overall) || !isset($overall['valid'])
            || $overall['valid'] !== true || !isset($overall['billing_total'])
            || !is_int($overall['billing_total'])
            || (array_key_exists('error', $overall) && $overall['error'] !== null)
            || $overall['billing_total'] !== $sum
            || !is_array($billing) || !isset($billing['candidates'])
            || !is_int($billing['candidates'])
            || $overall['billing_total'] !== $billing['candidates']) {
            $issues[] = 'REKONSILIASI_TOTAL_KANDIDAT_TIDAK_COCOK';
        }

        // Snapshot metadata is advisory and can be forged. It only catches
        // mismatched offline collections; it does not prove a router read.
        foreach (self::snapshotIssues($summary, $period) as $issue) {
            $issues[] = $issue;
        }

        // There is no trustworthy evidence here that a synthetic, offline
        // report describes the same live router snapshot as billing targets.
        $issues[] = 'BELUM_VERIFIKASI_ROUTER_NYATA';
        $issues[] = 'APPLY_TETAP_DIKUNCI';
        return self::result($issues);
    }

    /**
     * Do not trust a supplied valid=true flag: reconcile *every* aggregate
     * count to prevent corrupted or forged input being presented as clean.
     */
    private static function cleanReconciliationCounts($counts)
    {
        foreach (['billing', 'router', 'missing', 'extra',
            'duplicate_billing', 'duplicate_router', 'invalid'] as $key) {
            if (!array_key_exists($key, $counts) || !is_int($counts[$key])
                || $counts[$key] < 0) {
                return false;
            }
        }
        return $counts['billing'] === $counts['router']
            && $counts['missing'] === 0 && $counts['extra'] === 0
            && $counts['duplicate_billing'] === 0
            && $counts['duplicate_router'] === 0
            && $counts['invalid'] === 0;
    }

    /**
     * Require the same declared collection and billing period, plus <= 5
     * minutes between four UTC-normalized, offset-aware timestamps.
     * Never compare local wall clocks without an explicit timezone offset.
     */
    private static function snapshotIssues($summary, $billingPeriod)
    {
        $issues = [];
        $names = ['billing', 'router_structure', 'router_identity', 'target_reconciliation'];
        $times = [];
        $collections = [];
        foreach ($names as $name) {
            $section = isset($summary[$name]) ? $summary[$name] : null;
            $meta = is_array($section) && isset($section['snapshot'])
                ? $section['snapshot'] : null;
            if (!is_array($meta)) {
                $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_TIDAK_LENGKAP';
                continue;
            }

            $collection = isset($meta['collection_id']) ? $meta['collection_id'] : null;
            if (!is_string($collection) || !preg_match('/^[A-Za-z0-9_-]{8,64}$/D', $collection)) {
                $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_KOLEKSI_INVALID';
            } else {
                $collections[] = $collection;
            }

            $sectionPeriod = isset($meta['period']) ? $meta['period'] : null;
            if (!is_string($sectionPeriod) || $sectionPeriod !== $billingPeriod) {
                $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_PERIODE_BERBEDA';
            }

            $stamp = isset($meta['captured_at']) ? $meta['captured_at'] : null;
            if (!is_string($stamp)
                || !preg_match('/^20[0-9]{2}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(Z|[+-][0-9]{2}:[0-9]{2})$/D', $stamp)) {
                $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_WAKTU_INVALID';
                continue;
            }

            try {
                $date = new \DateTimeImmutable($stamp);
                if ($date->format('Y-m-d\TH:i:sP') !== str_replace('Z', '+00:00', $stamp)) {
                    $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_WAKTU_INVALID';
                    continue;
                }
                $times[] = $date->getTimestamp();
            } catch (\Exception $e) {
                $issues[] = 'SNAPSHOT_' . strtoupper($name) . '_WAKTU_INVALID';
            }
        }

        if (count($collections) === count($names) && count(array_unique($collections)) !== 1) {
            $issues[] = 'SNAPSHOT_KOLEKSI_BERBEDA';
        }
        if (count($times) === count($names) && max($times) - min($times) > 300) {
            $issues[] = 'SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT';
        }

        return $issues;
    }

    private static function result(array $issues)
    {
        $issues = array_values(array_unique($issues));
        sort($issues);
        return ['status' => 'BLOCKED', 'apply_allowed' => false, 'issues' => $issues];
    }
}
