<?php

namespace MBLogik\TCUAPIClient\Tests\Integration;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Config\Configuration;
use MBLogik\TCUAPIClient\Exceptions\TCUAPIException;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * A 5xx from TCU is their server failing, not their answer.
 *
 * Measured against the live `/admission/requestConfirmationCode` on 2026-09-08:
 * six identical calls returned 500 four times and 200 twice, the failures
 * arriving in ~1.5 seconds with an empty body and one success taking 35s. On
 * MS TCDC production every one of 13 attempts had failed, so no applicant
 * holding a multiple admission could be sent a confirmation code.
 *
 * The retry loop existed and `retry_attempts` was configured to 3, but it
 * caught only THROWN exceptions — and an HTTP 500 is a perfectly successful
 * exchange, so the response came straight back on the first attempt and the
 * retry never ran. Configured, apparently active, and dead.
 */
class TransientServerErrorRetryTest extends TestCase
{
    private const PATH = '/admission/requestConfirmationCode';

    private const OK = '<Response><ResponseParameters><f4indexno>S1001/0012/2014</f4indexno><StatusCode>200</StatusCode></ResponseParameters></Response>';

    public function testATransientFiveHundredIsRetriedUntilItSucceeds(): void
    {
        $http = new FakeHttpClient();
        $http->addResponseSequence(self::PATH, [
            [500, ''],
            [500, ''],
            [200, self::OK],
        ]);

        $client = new TCUAPIClient($this->getTestConfiguration(), $http);

        $result = $client->admissions()->requestConfirmationCode(
            'S1001/0012/2014',
            '0694605294',
            'applicant@example.com',
        );

        $this->assertIsArray($result);
        $this->assertCount(3, $http->requests, 'the two 500s must be retried, not returned');
    }

    public function testAFourHundredIsAnAnswerAndIsNotRetried(): void
    {
        $http = new FakeHttpClient();
        $http->addResponseSequence(self::PATH, [
            [400, '<Response><ResponseParameters><StatusCode>205</StatusCode></ResponseParameters></Response>'],
            [200, self::OK],
        ]);

        $client = new TCUAPIClient($this->getTestConfiguration(), $http);

        try {
            $client->admissions()->requestConfirmationCode('S1001/0012/2014', '0694605294', 'a@example.com');
            $this->fail('a 4xx should surface as an exception');
        } catch (TCUAPIException $e) {
            // Expected: bad credentials or a malformed payload are verdicts.
            // Repeating them just sends the same wrong request again.
        }

        $this->assertCount(1, $http->requests, 'a 4xx must not be retried');
    }

    public function testAPersistentFiveHundredStopsAtTheConfiguredAttempts(): void
    {
        $http = new FakeHttpClient();
        $http->addResponseSequence(self::PATH, [[500, ''], [500, ''], [500, ''], [500, ''], [500, '']]);

        $config = new Configuration([
            'username' => 'test_user',
            'security_token' => 'test_token_123',
            'base_url' => 'https://api.tcu.go.tz',
            'timeout' => 60,
            'retry_attempts' => 3,
            'enable_logging' => false,
            'enable_database_logging' => false,
            'enable_cache' => false,
        ]);

        $client = new TCUAPIClient($config, $http);

        try {
            $client->admissions()->requestConfirmationCode('S1001/0012/2014', '0694605294', 'a@example.com');
        } catch (\Throwable $e) {
            // An upstream that is genuinely down still has to fail.
        }

        // Bounded: retrying forever would hang the officer's screen instead.
        $this->assertCount(3, $http->requests, 'retries must stop at retry_attempts');
    }
}
