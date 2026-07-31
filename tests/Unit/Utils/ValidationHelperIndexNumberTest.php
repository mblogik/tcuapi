<?php

namespace MBLogik\TCUAPIClient\Tests\Unit\Utils;

use MBLogik\TCUAPIClient\Tests\TestCase;
use MBLogik\TCUAPIClient\Utils\ValidationHelper;

/**
 * Index number validation accepts both forms TCU identifies a candidate by: a
 * NECTA sitting index and a NECTA equivalence determination.
 *
 * Only the sitting form used to be accepted, so checkStatus() threw
 * ValidationException before sending anything for any candidate who entered on
 * an equivalence certificate. Callers record that as a failed check, which makes
 * those candidates permanently unverifiable rather than merely unverified.
 *
 * The rejections below matter as much as the acceptances. Every rejected value
 * here is real production data — accepting them is how they were stored in the
 * first place, and a truncated index reaching TCU produces a non-verdict reply
 * that reads as a clean failure.
 */
class ValidationHelperIndexNumberTest extends TestCase
{
    /**
     * @dataProvider indexNumbers
     */
    public function testItAcceptsSittingAndEquivalenceIndexNumbers(string $value, bool $expected)
    {
        $this->assertSame($expected, ValidationHelper::validateF4IndexNo($value));
        $this->assertSame($expected, ValidationHelper::validateF6IndexNo($value));
    }

    public static function indexNumbers(): array
    {
        return [
            // Sitting indexes — unchanged behaviour.
            'sitting' => ['S0526/0016/2023', true],
            'private centre sitting' => ['P4396/0055/2021', true],

            // Equivalence determinations — previously rejected outright.
            'equivalence' => ['EQ2023002158/2019', true],
            'equivalence other level' => ['EQ2019000995/2016', true],

            // A sitting index missing its year. Must stay rejected: this is the
            // exact shape that reached TCU and came back as a non-verdict.
            'sitting without its year' => ['S0526/0016', false],

            // Malformed equivalence numbers, all live production values.
            'equivalence without the year' => ['EQ2021004715', false],
            'equivalence trailing slash' => ['EQ2025001740/', false],
            'equivalence short determination' => ['EQ0515/0105', false],
            'equivalence non-year suffix' => ['EQ2019000336/217', false],
            'bare prefix' => ['EQ/', false],

            'lowercase sitting' => ['s0526/0016/2023', false],
            'empty' => ['', false],
            'unrelated' => ['MSCE 2681/93', false],
        ];
    }

    public function testItDistinguishesTheTwoForms()
    {
        $this->assertTrue(ValidationHelper::isNectaSitting('S0526/0016/2023'));
        $this->assertFalse(ValidationHelper::isNectaEquivalence('S0526/0016/2023'));

        $this->assertTrue(ValidationHelper::isNectaEquivalence('EQ2023002158/2019'));
        $this->assertFalse(ValidationHelper::isNectaSitting('EQ2023002158/2019'));
    }

    /**
     * AVN is NACTVET's instrument on a separate API. Widening NECTA index
     * validation must not have touched it.
     */
    public function testAvnValidationIsUnchanged()
    {
        $this->assertTrue(ValidationHelper::validateAVN('AVN123456'));
        $this->assertFalse(ValidationHelper::validateAVN('EQ2023002158/2019'));
        $this->assertFalse(ValidationHelper::validateAVN('S0526/0016/2023'));
    }
}
