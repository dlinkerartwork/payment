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

        // There is no trustworthy evidence here that a synthetic, offline
        // report describes the same live router snapshot as billing targets.
        $issues[] = 'BELUM_VERIFIKASI_ROUTER_NYATA';
        $issues[] = 'APPLY_TETAP_DIKUNCI';
        return self::result($issues);
    }

    private static function result(array $issues)
    {
        $issues = array_values(array_unique($issues));
        sort($issues);
        return ['status' => 'BLOCKED', 'apply_allowed' => false, 'issues' => $issues];
    }
}
