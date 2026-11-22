<?php

namespace Tests\Unit;

use App\Support\RouterResponseAudit;
use PHPUnit\Framework\TestCase;

class RouterResponseAuditTest extends TestCase
{
    private function valid()
    {
        return [
            'ftth' => [['.id' => '*1', 'comment' => '00001 SAMPLE', 'disabled' => 'false']],
            'pppoe' => [['.id' => '*2', 'comment' => '00002 SAMPLE', 'profile' => 'isolir']],
            'binding' => [['.id' => '*3', 'comment' => '00003 SAMPLE', 'disabled' => 'true']],
            'userman' => [['username' => 'TEST-USER', 'disabled' => 'no']],
        ];
    }

    public function testSyntheticResponsesPassAllFourChecks()
    {
        $result = RouterResponseAudit::audit($this->valid());
        $this->assertSame(['ftth', 'pppoe', 'binding', 'userman'], array_keys($result));
        foreach ($result as $item) {
            $this->assertTrue($item['ok']);
            $this->assertSame(1, $item['count']);
        }
    }

    public function testMissingFieldsAndEmptySamplesFailClosed()
    {
        $data = $this->valid();
        $data['ftth'][0]['comment'] = '';
        $data['pppoe'][0]['profile'] = null;
        $data['binding'] = [];
        unset($data['userman']);
        $result = RouterResponseAudit::audit($data);
        foreach ($result as $item) {
            $this->assertFalse($item['ok']);
        }
        $this->assertContains('FIELD_COMMENT_TIDAK_VALID', $result['ftth']['issues']);
        $this->assertContains('FIELD_PROFILE_TIDAK_VALID', $result['pppoe']['issues']);
        $this->assertContains('SAMPEL_KOSONG', $result['binding']['issues']);
        $this->assertContains('FORMAT_LIST_TIDAK_VALID', $result['userman']['issues']);
    }

    public function testDuplicateAndInvalidDisabledAreReportedWithoutRawData()
    {
        $data = $this->valid();
        $data['userman'][] = ['username' => 'TEST-USER', 'disabled' => 'INVALID'];
        $result = RouterResponseAudit::audit($data);
        $this->assertFalse($result['userman']['ok']);
        $this->assertContains('IDENTITAS_ROUTER_GANDA', $result['userman']['issues']);
        $this->assertStringNotContainsString('TEST-USER', json_encode($result));
    }

    public function testUnexpectedRowStructureIsRejected()
    {
        $data = $this->valid();
        $data['ftth'] = ['not' => 'a list'];
        $data['pppoe'] = ['bad row'];
        $result = RouterResponseAudit::audit($data);
        $this->assertContains('FORMAT_LIST_TIDAK_VALID', $result['ftth']['issues']);
        $this->assertContains('BARIS_TIDAK_VALID', $result['pppoe']['issues']);
    }
}
