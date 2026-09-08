<?php

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Resources\AdmissionResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * TCU's MobileNumber is String(12) — `255XXXXXXXXX`, no plus.
 *
 * Anything else comes back as an HTTP 500 with an EMPTY body: no StatusCode,
 * no description, nothing that reads like a validation failure. That silently
 * failed all 13 production attempts on MS TCDC, so nobody holding a multiple
 * admission could be sent a confirmation code, confirm, or register.
 *
 * Verified against the live API on 2026-09-08 — the same applicant that had
 * failed repeatedly returned StatusCode 223 the moment the number was 12
 * characters.
 */
class MobileNumberNormalisationTest extends TestCase
{
    public function testAPlusPrefixedNumberIsSentAsTwelveCharacters(): void
    {
        // The exact shape MS TCDC stores, and the exact shape TCU rejected.
        $this->assertSame('255667368335', AdmissionResource::normaliseMobileNumber('+255667368335'));
    }

    public function testALocalNumberBecomesACountryCodedOne(): void
    {
        $this->assertSame('255694605294', AdmissionResource::normaliseMobileNumber('0694605294'));
    }

    public function testAnAlreadyCorrectNumberIsLeftAlone(): void
    {
        $this->assertSame('255667368335', AdmissionResource::normaliseMobileNumber('255667368335'));
    }

    public function testFormattingIsStripped(): void
    {
        $this->assertSame('255667368335', AdmissionResource::normaliseMobileNumber('+255 (667) 368-335'));
    }

    public function testAForeignNumberIsNotGivenATanzanianCountryCode(): void
    {
        // Guessing a country code onto a foreign number would send somebody's
        // confirmation code to a stranger.
        $this->assertSame('447700900123', AdmissionResource::normaliseMobileNumber('+44 7700 900123'));
    }

    public function testTheWireRequestCarriesTheNormalisedNumber(): void
    {
        $http = new FakeHttpClient();
        $http->addResponse(
            '/admission/requestConfirmationCode',
            '<Response><ResponseParameters><StatusCode>223</StatusCode></ResponseParameters></Response>',
        );

        $client = new TCUAPIClient($this->getTestConfiguration(), $http);
        $client->admissions()->requestConfirmationCode('S4564/0002/2023', '+255667368335', 'a@example.com');

        $body = $http->requests[0]['body'] ?? '';

        // The whole point: what actually goes on the wire.
        $this->assertStringContainsString('<MobileNumber>255667368335</MobileNumber>', $body);
        $this->assertStringNotContainsString('+255', $body);
    }
}
