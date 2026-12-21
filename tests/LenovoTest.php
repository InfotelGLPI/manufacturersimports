<?php

/**
 * -------------------------------------------------------------------------
 * manufacturersimports plugin for GLPI
 * Copyright (C) 2015-2026 by the manufacturersimports Development Team.
 *
 * https://github.com/InfotelGLPI/manufacturersimports
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of manufacturersimports.
 *
 * manufacturersimports is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * manufacturersimports is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with manufacturersimports. If not, see <http://www.gnu.org/licenses/>.
 * --------------------------------------------------------------------------
 */

namespace GlpiPlugin\Manufacturersimports\Tests;

use GlpiPlugin\Manufacturersimports\Config;
use GlpiPlugin\Manufacturersimports\Manufacturers\Lenovo;
use PHPUnit\Framework\TestCase;

class LenovoTest extends TestCase
{
    private Lenovo $lenovo;

    protected function setUp(): void
    {
        $this->lenovo = new Lenovo();
    }

    // Builds a minimal HTML page embedding the window.ds_warranties JS variable.
    private function buildPage(array $data): string
    {
        return '<html><script>window.ds_warranties || ' . json_encode($data) . ';</script></html>';
    }

    public function testGetSupplierInfoBuildsUrlWithSerial(): void
    {
        $info = $this->lenovo->getSupplierInfo('ABCD1234');

        $this->assertSame(Config::LENOVO, $info['name']);
        // Warranty API (the public page refuses curl), the public page for the user
        $this->assertSame('https://supportapi.lenovo.com/v2.5/warranty?Serial=ABCD1234', $info['url']);
        $this->assertStringStartsWith('https://supportapi.lenovo.com/v2.5/warranty', $info['supplier_url']);
        $this->assertSame('https://pcsupport.lenovo.com/products/ABCD1234/warranty', $info['url_web']);
    }

    public function testGetSupplierInfoEncodesTheSerial(): void
    {
        $info = $this->lenovo->getSupplierInfo('AB/CD 12');

        $this->assertSame('https://supportapi.lenovo.com/v2.5/warranty?Serial=AB%2FCD%2012', $info['url']);
    }

    public function testGetSearchFieldReturnsFalse(): void
    {
        $this->assertFalse($this->lenovo->getSearchField());
    }

    // getBuyDate -----------------------------------------------------------

    public function testGetBuyDateReturnsMachineStartDate(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-03-01', 'End' => '2023-02-28', 'Type' => 'Depot', 'Name' => 'Base Warranty'],
            ],
        ]);

        $result = $this->lenovo->getBuyDate($page);

        $this->assertStringContainsString('2020-03-01', $result);
    }

    public function testGetBuyDateFallsBackToShipedWhenNoMachineCategory(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'SOFTWARE', 'Start' => '2020-01-01', 'End' => '2022-12-31', 'Type' => 'T', 'Name' => 'N'],
            ],
            'Shiped' => '2020-02-10',
        ]);

        $result = $this->lenovo->getBuyDate($page);

        $this->assertStringContainsString('2020-02-10', $result);
    }

    public function testGetBuyDateReturnsZeroDateWhenNoData(): void
    {
        $page = $this->buildPage(['BaseWarranties' => []]);

        $result = $this->lenovo->getBuyDate($page);

        $this->assertSame('0000-00-00', $result);
    }

    // getExpirationDate ----------------------------------------------------

    public function testGetExpirationDateReturnsLatestEndDateFromBase(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2022-12-31', 'Type' => 'T', 'Name' => 'N'],
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2025-03-15', 'Type' => 'T', 'Name' => 'N'],
            ],
        ]);

        $result = $this->lenovo->getExpirationDate($page);

        $this->assertStringContainsString('2025-03-15', $result);
    }

    public function testGetExpirationDatePrefersUpmaOverBaseWhenLater(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2023-01-01', 'Type' => 'Depot', 'Name' => 'Base'],
            ],
            'UpmaWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2021-06-01', 'End' => '2026-06-01', 'Type' => 'Onsite', 'Name' => 'Premier'],
            ],
        ]);

        $result = $this->lenovo->getExpirationDate($page);

        $this->assertStringContainsString('2026-06-01', $result);
    }

    public function testGetExpirationDateIgnoresNonMachineCategories(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'SOFTWARE', 'Start' => '2020-01-01', 'End' => '2030-12-31', 'Type' => 'T', 'Name' => 'N'],
                ['Category' => 'MACHINE',  'Start' => '2020-01-01', 'End' => '2023-01-01', 'Type' => 'T', 'Name' => 'N'],
            ],
        ]);

        $result = $this->lenovo->getExpirationDate($page);

        $this->assertStringContainsString('2023-01-01', $result);
        $this->assertStringNotContainsString('2030', $result);
    }

    public function testGetExpirationDateReturnsZeroDateWhenNoMachineWarranty(): void
    {
        $page = $this->buildPage(['BaseWarranties' => []]);

        $result = $this->lenovo->getExpirationDate($page);

        $this->assertSame('0000-00-00', $result);
    }

    // getStartDate ---------------------------------------------------------

    public function testGetStartDateReturnsStartOfWarrantyWithLatestEnd(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2019-06-01', 'End' => '2022-05-31', 'Type' => 'T', 'Name' => 'N'],
                ['Category' => 'MACHINE', 'Start' => '2021-03-10', 'End' => '2024-03-09', 'Type' => 'T', 'Name' => 'N'],
            ],
        ]);

        $result = $this->lenovo->getStartDate($page);

        // start date of the warranty that ends latest (2024-03-09)
        $this->assertStringContainsString('2021-03-10', $result);
    }

    // getWarrantyInfo ------------------------------------------------------

    public function testGetWarrantyInfoReturnsTypeAndName(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2023-01-01', 'Type' => 'Depot', 'Name' => 'Base Warranty'],
            ],
        ]);

        $result = $this->lenovo->getWarrantyInfo($page);

        $this->assertSame('Depot - Base Warranty', $result);
    }

    public function testGetWarrantyInfoPrefersUpmaWarrantyWhenPresent(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2023-01-01', 'Type' => 'Depot', 'Name' => 'Base'],
            ],
            'UpmaWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2021-06-01', 'End' => '2026-06-01', 'Type' => 'Onsite', 'Name' => 'Premier Support'],
            ],
        ]);

        $result = $this->lenovo->getWarrantyInfo($page);

        $this->assertSame('Onsite - Premier Support', $result);
    }

    public function testGetWarrantyInfoIgnoresNonMachineCategories(): void
    {
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'SOFTWARE', 'Start' => '2020-01-01', 'End' => '2025-12-31', 'Type' => 'T', 'Name' => 'N'],
            ],
        ]);

        $result = $this->lenovo->getWarrantyInfo($page);

        $this->assertSame('', $result);
    }

    public function testGetWarrantyInfoTruncatesAt255Characters(): void
    {
        $long_name = str_repeat('X', 260);
        $page = $this->buildPage([
            'BaseWarranties' => [
                ['Category' => 'MACHINE', 'Start' => '2020-01-01', 'End' => '2023-01-01', 'Type' => 'T', 'Name' => $long_name],
            ],
        ]);

        $result = $this->lenovo->getWarrantyInfo($page);

        $this->assertLessThanOrEqual(254, strlen($result));
    }
    // Warranty API (v2.5) --------------------------------------------------

    // Answer of https://supportapi.lenovo.com/v2.5/warranty?Serial=...
    private function buildApiAnswer(array $data): string
    {
        return json_encode($data + ['Serial' => 'ABCD1234', 'InWarranty' => true]);
    }

    public function testApiBuyDateIsThePurchaseDate(): void
    {
        $answer = $this->buildApiAnswer([
            'Purchased' => '2021-04-12T00:00:00Z',
            'Shipped'   => '2021-04-01T00:00:00Z',
            'Warranty'  => [
                ['Type' => 'BASE', 'Name' => 'Depot', 'Start' => '2021-04-20T00:00:00Z', 'End' => '2024-04-19T00:00:00Z'],
            ],
        ]);

        $this->assertSame('2021-04-12', $this->lenovo->getBuyDate($answer));
    }

    public function testApiBuyDateFallsBackToBaseWarrantyThenShipped(): void
    {
        $with_base = $this->buildApiAnswer([
            'Shipped'  => '2021-04-01T00:00:00Z',
            'Warranty' => [
                ['Type' => 'UPGRADE', 'Name' => 'Onsite', 'Start' => '2022-01-01T00:00:00Z', 'End' => '2026-01-01T00:00:00Z'],
                ['Type' => 'BASE', 'Name' => 'Depot', 'Start' => '2021-04-20T00:00:00Z', 'End' => '2024-04-19T00:00:00Z'],
            ],
        ]);
        $this->assertSame('2021-04-20', $this->lenovo->getBuyDate($with_base));

        $shipped_only = $this->buildApiAnswer(['Shipped' => '2021-04-01T00:00:00Z', 'Warranty' => []]);
        $this->assertSame('2021-04-01', $this->lenovo->getBuyDate($shipped_only));
    }

    public function testApiDatesAndInfoComeFromTheWarrantyEndingLast(): void
    {
        $answer = $this->buildApiAnswer([
            'Purchased' => '2021-04-12T00:00:00Z',
            'Warranty'  => [
                ['Type' => 'BASE', 'Name' => 'Depot', 'Start' => '2021-04-20T00:00:00Z', 'End' => '2024-04-19T00:00:00Z'],
                ['Type' => 'UPGRADE', 'Name' => 'Premier Support', 'Start' => '2024-04-20T00:00:00Z', 'End' => '2026-04-19T00:00:00Z'],
            ],
        ]);

        $this->assertSame('2024-04-20', $this->lenovo->getStartDate($answer));
        $this->assertSame('2026-04-19', $this->lenovo->getExpirationDate($answer));
        $this->assertSame('UPGRADE - Premier Support', $this->lenovo->getWarrantyInfo($answer));
    }

    public function testApiAnswerWithoutWarrantyGivesEmptyDates(): void
    {
        $answer = $this->buildApiAnswer(['Warranty' => []]);

        $this->assertSame('0000-00-00', $this->lenovo->getBuyDate($answer));
        $this->assertSame('0000-00-00', $this->lenovo->getExpirationDate($answer));
        $this->assertSame('', $this->lenovo->getWarrantyInfo($answer));
    }

    public function testApiErrorAnswerGivesEmptyDates(): void
    {
        // Wrong or missing ClientID: the API answers an error, without warranty
        $this->assertSame('0000-00-00', $this->lenovo->getExpirationDate('{"ErrorCode":401,"ErrorMessage":"Unauthorized"}'));
        $this->assertSame('0000-00-00', $this->lenovo->getExpirationDate(''));
        $this->assertSame('', $this->lenovo->getWarrantyInfo('not json'));
    }
}
