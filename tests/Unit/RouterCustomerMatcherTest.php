<?php

namespace Tests\Unit;

use App\Support\RouterCustomerMatcher;
use PHPUnit\Framework\TestCase;

class RouterCustomerMatcherTest extends TestCase
{
    public function testMatchesStandaloneCustomerId()
    {
        $this->assertTrue(RouterCustomerMatcher::matches('00499 PAK BUD', '00499'));
        $this->assertTrue(RouterCustomerMatcher::matches('pelanggan:00499; ftth', '00499'));
    }

    public function testDoesNotMatchSubstringOrOtherCustomer()
    {
        $this->assertFalse(RouterCustomerMatcher::matches('100499 PELANGGAN LAIN', '00499'));
        $this->assertFalse(RouterCustomerMatcher::matches('004990 PELANGGAN LAIN', '00499'));
        $this->assertFalse(RouterCustomerMatcher::matches('A00499', '00499'));
        $this->assertFalse(RouterCustomerMatcher::matches('00499A', '00499'));
        $this->assertFalse(RouterCustomerMatcher::matches('00500', '00499'));
    }

    public function testDoesNotAcceptMissingOrNonNumericCustomerIds()
    {
        $this->assertFalse(RouterCustomerMatcher::matches('00499', ''));
        $this->assertFalse(RouterCustomerMatcher::matches('00499', null));
        $this->assertFalse(RouterCustomerMatcher::matches('00499', '49a'));
    }

    public function testPreservesLeadingZeros()
    {
        $this->assertTrue(RouterCustomerMatcher::matches('00499', '00499'));
        $this->assertFalse(RouterCustomerMatcher::matches('00499', '499'));
    }
    public function testThreeRouterTypesSelectOnlyCorrectCustomer()
    {
        $fixtures = [
            'FTTH address-list' => [
                ['.id' => '*A', 'comment' => '00499 PELANGGAN'],
                ['.id' => '*B', 'comment' => '100499 OTHER'],
            ],
            'PPPOE secret' => [
                ['.id' => '*C', 'comment' => 'Customer:00499 PPP'],
                ['.id' => '*D', 'comment' => '004990 PPP'],
            ],
            'HOTSPOT binding' => [
                ['.id' => '*E', 'comment' => 'ID=00499; hotspot'],
                ['.id' => '*F', 'comment' => 'A00499'],
            ],
        ];
        $expected = ['*A', '*C', '*E'];
        $actual = [];
        foreach ($fixtures as $rows) {
            $actual[] = RouterCustomerMatcher::uniqueEntryId($rows, '00499');
            $this->assertNull(RouterCustomerMatcher::uniqueEntryId($rows, '00500'));
        }
        $this->assertSame($expected, $actual);
    }

    public function testDuplicateMatchesAreRejectedRatherThanUpdatingMultipleEntries()
    {
        $rows = [
            ['.id' => '*A', 'comment' => '00499 PELANGGAN'],
            ['.id' => '*B', 'comment' => 'customer:00499'],
        ];
        $this->assertNull(RouterCustomerMatcher::uniqueEntryId($rows, '00499'));
        $this->assertSame('*A', RouterCustomerMatcher::uniqueEntryId(
            [['.id' => '*A', 'comment' => '00499']], '00499'
        ));
    }

    public function testEmptyOrMissingEntryIdFailsClosed()
    {
        $this->assertNull(RouterCustomerMatcher::uniqueEntryId(
            [['comment' => '00499']], '00499'
        ));
        $this->assertNull(RouterCustomerMatcher::uniqueEntryId(
            [['.id' => '', 'comment' => '00499']], '00499'
        ));
        $this->assertNull(RouterCustomerMatcher::uniqueEntryId(
            [['.id' => '*A', 'comment' => '00499']], ''
        ));
        $this->assertNull(RouterCustomerMatcher::uniqueEntryId(
            [['.id' => '*A', 'comment' => '004990']], '00499'
        ));
    }

}
