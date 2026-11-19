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
}
