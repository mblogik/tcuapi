<?php

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * An empty value goes on the wire as an open+close pair, the form TCU accepts
 * (OSIM's <Mname></Mname>), never self-closed: TCU answered 207 to a 3.19
 * staff row whose only difference was <Mname/> (MSTCDC, 28 Nov 2026).
 */
class EmptyElementSerialisationTest extends TestCase
{
    private function staffRow(array $overrides = []): array
    {
        return array_merge([
            'Fname' => 'Test', 'Mname' => '', 'Surname' => 'Person', 'Tittle' => 'Dr.', 'Gender' => 'Male',
            'HighestQualifications' => 'Doctorate Degree', 'EmploymentStatus' => 'Full Time',
            'StaffSpecialization' => 'Linguistics', 'SourceInstitution' => 'Test Institute',
            'YearOfBirth' => '1987', 'Nationality' => 'Tanzanian', 'PhysicalChallenges' => 'None',
            'StaffRank' => 'Lecturer', 'Email' => 'test@example.com', 'StaffRole' => 'Academic',
            'LevelOfTeaching' => 'Bachelor Degree', 'StaffId' => 'T-0001', 'NationalIdNumber' => null,
        ], $overrides);
    }

    private function sentBody(array $rows): string
    {
        $http = new FakeHttpClient();
        $http->addResponse(
            '/applicants/submitInstitutionStaff',
            '<Response><ResponseParameters><StatusCode>200</StatusCode></ResponseParameters></Response>',
        );

        (new TCUAPIClient($this->getTestConfiguration(), $http))->applicants()->submitInstitutionStaff($rows);

        return (string) ($http->requests[0]['body'] ?? '');
    }

    public function testAnEmptyMiddleNameIsSentAsAnOpenAndCloseTag(): void
    {
        $body = $this->sentBody([$this->staffRow()]);

        $this->assertStringContainsString('<Mname></Mname>', $body);
        $this->assertStringNotContainsString('<Mname/>', $body);
    }

    public function testANullValueIsAlsoSentAsAnOpenAndCloseTag(): void
    {
        $body = $this->sentBody([$this->staffRow()]);

        $this->assertStringContainsString('<NationalIdNumber></NationalIdNumber>', $body);
        $this->assertDoesNotMatchRegularExpression('#<\w+\s*/>#', $body, 'No element anywhere is self-closed.');
    }

    public function testFilledValuesAreUnchanged(): void
    {
        $body = $this->sentBody([$this->staffRow(['Mname' => 'Ally'])]);

        $this->assertStringContainsString('<Mname>Ally</Mname>', $body);
        $this->assertStringContainsString('<HighestQualifications>Doctorate Degree</HighestQualifications>', $body);
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', ltrim($body));
    }
}
