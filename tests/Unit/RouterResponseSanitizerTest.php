<?php

namespace Tests\Unit;

use App\Support\RouterResponseSanitizer;
use App\Support\RouterResponseAudit;
use PHPUnit\Framework\TestCase;

class RouterResponseSanitizerTest extends TestCase
{
    public function testRemovesSensitiveFieldsAndPreservesRequiredShape()
    {
        $raw = [
            'ftth' => [
                ['.id' => '*REAL', 'comment' => '00377 JOHN DOE 081234567', 'disabled' => 'false',
                    'address' => '192.0.2.10', 'password' => 'SECRET-ONE'],
            ],
            'pppoe' => [
                ['.id' => '*PPP', 'comment' => '00887 PERSON', 'profile' => 'premium',
                    'secret' => 'SECRET-TWO'],
            ],
            'binding' => [
                ['.id' => '*BIND', 'comment' => '09090 PERSON', 'disabled' => true,
                    'mac-address' => 'AA:BB:CC:DD:EE:FF'],
            ],
            'userman' => [
                ['username' => 'PRIVATE-NAME', 'disabled' => 'yes',
                    'password' => 'SECRET-THREE'],
            ],
        ];
        $clean = RouterResponseSanitizer::sanitize($raw);
        $serialized = json_encode($clean);
        foreach (['JOHN DOE', '081234567', 'PRIVATE-NAME', 'SECRET-ONE',
            'SECRET-TWO', 'SECRET-THREE', '192.0.2.10', '*REAL', 'AA:BB'] as $secret) {
            $this->assertStringNotContainsString($secret, $serialized);
        }
        foreach (RouterResponseAudit::audit($clean) as $result) {
            $this->assertTrue($result['ok']);
        }
    }

    public function testDuplicateRouterIdsAndUsernamesRemainDetectable()
    {
        $raw = [
            'ftth' => [
                ['.id' => '*REAL', 'comment' => 'ONE', 'disabled' => 'false'],
                ['.id' => '*REAL', 'comment' => 'TWO', 'disabled' => 'true'],
            ],
            'userman' => [
                ['username' => 'PRIVATE-NAME', 'disabled' => 'no'],
                ['username' => 'PRIVATE-NAME', 'disabled' => 'yes'],
            ],
        ];
        $clean = RouterResponseSanitizer::sanitize($raw);
        $this->assertSame($clean['ftth'][0]['.id'], $clean['ftth'][1]['.id']);
        $this->assertSame($clean['userman'][0]['username'], $clean['userman'][1]['username']);
        $audit = RouterResponseAudit::audit($clean);
        $this->assertContains('IDENTITAS_ROUTER_GANDA', $audit['ftth']['issues']);
        $this->assertContains('IDENTITAS_ROUTER_GANDA', $audit['userman']['issues']);
    }

    public function testMissingFieldsStayMissingAndUnsupportedFieldsAreDropped()
    {
        $clean = RouterResponseSanitizer::sanitize([
            'ftth' => [['.id' => '*A', 'unexpected' => 'PRIVATE']],
            'private_network' => [['password' => 'NOPE']],
        ]);
        $this->assertArrayNotHasKey('private_network', $clean);
        $this->assertArrayNotHasKey('comment', $clean['ftth'][0]);
        $this->assertStringNotContainsString('PRIVATE', json_encode($clean));
        $this->assertFalse(RouterResponseAudit::audit($clean)['ftth']['ok']);
    }
}
