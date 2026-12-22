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

namespace GlpiPlugin\Manufacturersimports\Manufacturers;

use CommonDBTM;
use Document;
use Html;
use Search;

/**
 * Class Manufacturer
 */
class Manufacturer extends CommonDBTM
{
    /**
     * @param $ID
     * @param $sel
     * @param bool $otherSerial
     * @return string
     */
    public function showCheckbox($ID, $sel, $otherSerial = false)
    {
        $name = "item[" . $ID . "]";
        return Html::getCheckbox(["name" => $name, "value" => 1, "selected" => $sel]);
    }

    /**
     * @param $output_type
     * @param $header_num
     * @return bool
     */
    public function showItemTitle($output_type, $header_num)
    {
        return false;
    }

    /**
     * @param $output_type
     * @param bool $otherSerial
     * @param $item_num
     * @param $row_num
     * @return bool
     */
    public function showItem($output_type, $item_num, $row_num, $otherSerial = false)
    {
        return false;
    }

    /**
     * @param $output_type
     * @param $header_num
     * @return bool
     */
    public function showDocTitle($output_type, $header_num)
    {
        return false;
    }

    /**
     * @param $output_type
     * @param $item_num
     * @param $row_num
     * @param null $doc
     * @return string
     */
    public function showDocItem($output_type, $item_num, $row_num, $documents_id = null)
    {
        $doc = new Document();
        if ($doc->getFromDB($documents_id)) {
            return  Search::showItem(
                $output_type,
                $doc->getDownloadLink(),
                $item_num,
                $row_num,
            );
        }
        return Search::showItem($output_type, "", $item_num, $row_num);
    }

    /**
     * Content of the "New warranty attached" cell of the pre-import list
     *
     * @param int $ID
     *
     * @return string
     */
    public function getWarrantyItem($ID): string
    {
        return htmlescape(__('Automatic', 'manufacturersimports'))
            . Html::hidden('to_warranty_duration' . $ID, ['value' => 0]);
    }

    /**
     * Get supplier information with url
     *
     * @param null $compSerial
     * @param null $otherserial
     * @param null $key
     * @param null $supplierUrl
     * @return mixed
     */
    public function getSupplierInfo(
        $compSerial = null,
        $otherSerial = null,
        $key = null,
        $apisecret = null,
        $supplierUrl = null
    ) {}

    /**
     * Get buy date of object
     *
     * @param $contents
     */
    public function getBuyDate($contents) {}

    /**
     * Get start date of warranty
     *
     * @param $contents
     * @return mixed
     */
    public function getStartDate($contents)
    {
        return false;
    }

    /**
     * Get expiration date of warranty
     *
     * @param $contents
     */
    public function getExpirationDate($contents) {}

    /**
     * Get warranty info
     *
     * @param $contents
     */
    public function getWarrantyInfo($contents) {}

    /**
     * Summary of getToken
     * @param  $config
     * @return mixed
     */
    public static function getToken($config)
    {
        return false;
    }


    /**
     * Summary of getWarrantyUrl
     * @param  $config
     * @param  $compSerial
     * @return string[]|boolean
     */
    public static function getWarrantyUrl($config, $compSerial)
    {
        return false;
    }

    /**
     * Returns the config form field name whose value should be used as the connectivity test URL.
     * Override in subclasses that use a different field (e.g. token_url for OAuth suppliers).
     */
    public function getTestUrlField(): string
    {
        return 'supplier_url';
    }

    /**
     * Help shown on the config form: how to get the credentials of the manufacturer API.
     *
     * @return array{text?: string, url?: string} empty when the manufacturer needs no credentials
     */
    public function getConfigHelp(): array
    {
        return [];
    }
}
