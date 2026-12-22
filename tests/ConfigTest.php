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
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testGetSuppliersContainsAllExpectedVendors(): void
    {
        $suppliers = Config::getSuppliers();

        $this->assertArrayHasKey(Config::DELL, $suppliers);
        $this->assertArrayHasKey(Config::HP, $suppliers);
        $this->assertArrayHasKey(Config::FUJITSU, $suppliers);
        $this->assertArrayHasKey(Config::TOSHIBA, $suppliers);
        $this->assertArrayHasKey(Config::LENOVO, $suppliers);
        $this->assertArrayHasKey(Config::WORTMANN_AG, $suppliers);
    }

    public function testGetSuppliersIncludesEmptyEntry(): void
    {
        $suppliers = Config::getSuppliers();

        $this->assertArrayHasKey(-1, $suppliers);
    }

    public function testVendorConstantValues(): void
    {
        $this->assertSame('Dell', Config::DELL);
        $this->assertSame('HP', Config::HP);
        $this->assertSame('Fujitsu', Config::FUJITSU);
        $this->assertSame('Toshiba', Config::TOSHIBA);
        $this->assertSame('Lenovo', Config::LENOVO);
        $this->assertSame('Wortmann_ag', Config::WORTMANN_AG);
    }

    public function testPrepareInputForAddKeepsAllowedFields(): void
    {
        $config = $this->newConfig();

        $input = [
            'name'             => 'Dell',
            'manufacturers_id' => 151,
            'supplier_url'     => 'https://example.com',
            'entities_id'      => 1,
            'is_recursive'     => 1,
        ];

        $result = $config->prepareInputForAdd($input);

        $this->assertArrayHasKey('name', $result);
        $this->assertArrayHasKey('supplier_url', $result);
        $this->assertArrayHasKey('entities_id', $result);
        $this->assertArrayHasKey('is_recursive', $result);
    }

    public function testPrepareInputForAddDefaultsCredentialFieldsWhenAbsent(): void
    {
        // Fujitsu/Toshiba/Wortmann configs have no supplier_secret in the form.
        // The column has no DB default, so prepareInputForAdd must supply one.
        $config = $this->newConfig();

        $result = $config->prepareInputForAdd(['name' => 'Fujitsu', 'manufacturers_id' => 1906, 'entities_id' => 0]);

        $this->assertArrayHasKey('supplier_secret', $result);
        $this->assertArrayHasKey('supplier_key', $result);
        $this->assertArrayHasKey('token_url', $result);
        $this->assertArrayHasKey('warranty_url', $result);
        $this->assertSame('', $result['supplier_secret']);
    }

    public function testPrepareInputForAddEncryptsProvidedCredentials(): void
    {
        $config = $this->newConfig();

        $result = $config->prepareInputForAdd([
            'name'             => 'Dell',
            'manufacturers_id' => 151,
            'supplier_key'     => 'my-client-id',
            'supplier_secret'  => 'my-secret',
        ]);

        // Secrets must never be stored in plaintext: prepareInputForAdd encrypts
        // them before they reach the database.
        $this->assertArrayHasKey('supplier_key', $result);
        $this->assertArrayHasKey('supplier_secret', $result);
        $this->assertNotSame('my-client-id', $result['supplier_key']);
        $this->assertNotSame('my-secret', $result['supplier_secret']);
    }

    public function testPrepareInputForAddRemovesUnknownFields(): void
    {
        $config = $this->newConfig();

        $input = [
            'name'             => 'Dell',
            'manufacturers_id' => 151,
            'unknown_field'    => 'should_be_removed',
            'inject_sql'       => "'; DROP TABLE --",
        ];

        $result = $config->prepareInputForAdd($input);

        $this->assertArrayNotHasKey('unknown_field', $result);
        $this->assertArrayNotHasKey('inject_sql', $result);
        $this->assertArrayHasKey('name', $result);
    }

    public function testPrepareInputForUpdateKeepsAllowedFields(): void
    {
        $config = new Config();

        $input = [
            'id'           => 5,
            'supplier_key' => 'abc123',
            'token_url'    => 'https://token.example.com',
        ];

        $result = $config->prepareInputForUpdate($input);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('supplier_key', $result);
        $this->assertArrayHasKey('token_url', $result);
    }

    public function testPrepareInputForUpdateRemovesUnknownFields(): void
    {
        $config = new Config();

        $input = [
            'id'         => 5,
            'bad_field'  => 'should_not_pass',
        ];

        $result = $config->prepareInputForUpdate($input);

        $this->assertArrayNotHasKey('bad_field', $result);
        $this->assertArrayHasKey('id', $result);
    }

    public function testDefaultTypesContainKnownItemtypes(): void
    {
        $this->assertContains('Computer', Config::$types);
        $this->assertContains('Monitor', Config::$types);
        $this->assertContains('Printer', Config::$types);
    }

    public function testRegisterTypeAddsNewItemtype(): void
    {
        $originalTypes = Config::$types;

        Config::registerType('SomeCustomAsset');
        $this->assertContains('SomeCustomAsset', Config::$types);

        Config::$types = $originalTypes;
    }

    public function testRegisterTypeDoesNotAddDuplicate(): void
    {
        $originalTypes = Config::$types;

        Config::registerType('Computer');
        $occurrences = count(array_keys(Config::$types, 'Computer'));
        $this->assertSame(1, $occurrences);

        Config::$types = $originalTypes;
    }

    public function testGetTypesAllReturnsAllTypes(): void
    {
        $types = Config::getTypes(true);

        $this->assertNotEmpty($types);
        $this->assertContains('Computer', $types);
    }

    public function testGetCustomAssetTypesDegradesWithoutDefinitions(): void
    {
        // No asset definition is bootstrapped in a unit test context: the
        // accessor must return an empty list rather than fail.
        $this->assertSame([], Config::getCustomAssetTypes());
    }

    public function testGetTypesAllIncludesCustomAssetTypes(): void
    {
        $types = Config::getTypes(true);

        foreach (Config::getCustomAssetTypes() as $classname) {
            $this->assertContains($classname, $types);
        }
        // The classic itemtypes are never dropped by the merge.
        foreach (Config::$types as $classname) {
            $this->assertContains($classname, $types);
        }
    }
    public function testPrepareInputForAddRejectsUnknownManufacturerName(): void
    {
        $result = $this->newConfig()->prepareInputForAdd(['name' => 'Foo', 'manufacturers_id' => 151]);

        $this->assertFalse($result);
    }

    public function testPrepareInputForAddRequiresGlpiManufacturer(): void
    {
        // Items are matched to their config by manufacturer: without one, the
        // config would apply to every device having no manufacturer.
        $result = $this->newConfig()->prepareInputForAdd(['name' => 'Dell', 'manufacturers_id' => 0]);

        $this->assertFalse($result);
    }

    public function testPrepareInputForAddRejectsSecondConfigInSameEntity(): void
    {
        $result = $this->newConfig(1)->prepareInputForAdd(['name' => 'Dell', 'manufacturers_id' => 151, 'entities_id' => 0]);

        $this->assertFalse($result);
    }

    public function testPreconfigLeavesCredentialsEmpty(): void
    {
        foreach ([Config::DELL, Config::HP, Config::LENOVO] as $supplier) {
            $config = new Config();
            $config->preconfig($supplier);

            $this->assertArrayNotHasKey('supplier_key', $config->fields, $supplier);
            $this->assertArrayNotHasKey('supplier_secret', $config->fields, $supplier);
        }
    }

    /**
     * Config whose database lookup of existing configs is replaced by a fixed count.
     */
    private function newConfig(int $existing = 0): Config
    {
        $config = new class extends Config {
            public static int $existing = 0;

            protected static function countConfigs(array $criteria): int
            {
                return self::$existing;
            }
        };
        $config::$existing = $existing;

        return $config;
    }
}
