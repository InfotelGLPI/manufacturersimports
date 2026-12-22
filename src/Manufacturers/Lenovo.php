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

use GlpiPlugin\Manufacturersimports\Config;
use GlpiPlugin\Manufacturersimports\PostImport;
use Html;
use Search;

/**
 * Class Lenovo
 */
class Lenovo extends Manufacturer
{
    /**
     * @see Manufacturer::showCheckbox()
     */
    public function showCheckbox($ID, $sel, $otherSerial = false)
    {
        $name = "item[" . $ID . "]";
        return Html::getCheckbox(["name" => $name, "value" => 1, "selected" => $sel]);

    }

    /**
     * @see Manufacturer::showItemTitle()
     */
    public function showItemTitle($output_type, $header_num)
    {
        return Search::showHeaderItem($output_type, __('Model number', 'manufacturersimports'), $header_num);
    }

    /**
     * @see Manufacturer::showDocTitle()
     */
    public function showDocTitle($output_type, $header_num)
    {
        return Search::showHeaderItem($output_type, __('File'), $header_num);
    }

    /**
     * @see Manufacturer::showItem()
     */
    public function showItem($output_type, $item_num, $row_num, $otherSerial = false)
    {
        return false;
    }

    public function getSearchField()
    {
        return false;
    }

    /**
     * @see Manufacturer::getSupplierInfo()
     */
    public function getSupplierInfo(
        $compSerial = null,
        $otherSerial = null,
        $key = null,
        $apisecret = null,
        $supplierUrl = null
    ) {

        $serial_path          = rawurlencode((string) $compSerial);
        $info["name"]         = Config::LENOVO;
        // Lenovo Warranty API (header "ClientID" = supplier key) : the public page
        // pcsupport.lenovo.com is behind an anti-bot protection that refuses curl (HTTP 403).
        $info["supplier_url"] = "https://supportapi.lenovo.com/v2.5/warranty?Serial=";
        $info["url"]          = "https://supportapi.lenovo.com/v2.5/warranty?Serial=" . $serial_path;
        // Link shown to the user: the public warranty page, opened in a browser
        $info["url_web"]      = "https://pcsupport.lenovo.com/products/$serial_path/warranty";
        return $info;
    }

    /**
     * @see Manufacturer::getConfigHelp()
     */
    public function getConfigHelp(): array
    {
        return [
            'text' => __('The Lenovo warranty API needs a client id (no secret). Lenovo only issues it on request: ask your manager, or your Lenovo sales representative, to request a Warranty API ClientID for your company. Without it, the import fails with an authentication error.', 'manufacturersimports'),
        ];
    }

    /**
     * Normalise the supplier answer: JSON of the Warranty API (v2.5), or the
     * former pcsupport HTML page (window.ds_warranties) as a fallback.
     *
     * @param string $contents
     *
     * @return array{buy: string, start: string, end: string, info: string}
     */
    private static function parseWarranties($contents)
    {
        $result = ['buy' => '', 'start' => '', 'end' => '', 'info' => ''];
        if (!is_string($contents) || $contents === '') {
            return $result;
        }

        $warranties = [];
        $data       = json_decode($contents, true);
        if (is_array($data) && isset($data['Warranty']) && is_array($data['Warranty'])) {
            // Warranty API
            foreach ($data['Warranty'] as $warranty) {
                if (is_array($warranty)) {
                    $warranties[] = $warranty;
                }
            }
            $buy = $data['Purchased'] ?? '';
            if (empty($buy)) {
                foreach ($warranties as $warranty) {
                    if (($warranty['Type'] ?? '') === 'BASE' && !empty($warranty['Start'])) {
                        $buy = $warranty['Start'];
                        break;
                    }
                }
            }
            if (empty($buy)) {
                $buy = $data['Shipped'] ?? '';
            }
            $result['buy'] = self::toDate($buy);
        } else {
            // Former pcsupport page
            $json = stristr($contents, 'window.ds_warranties');
            if ($json === false) {
                return $result;
            }
            $json = substr($json, strlen('window.ds_warranties || '));
            $json = strtok($json, ";");
            $data = json_decode((string) $json, true);
            if (!is_array($data)) {
                return $result;
            }
            foreach (['BaseWarranties', 'UpmaWarranties'] as $list) {
                foreach ($data[$list] ?? [] as $warranty) {
                    if (is_array($warranty) && ($warranty['Category'] ?? '') === 'MACHINE') {
                        $warranties[] = $warranty;
                    }
                }
            }
            $buy = '';
            foreach ($data['BaseWarranties'] ?? [] as $warranty) {
                if (is_array($warranty) && ($warranty['Category'] ?? '') === 'MACHINE') {
                    $buy = $warranty['Start'] ?? '';
                }
            }
            if (empty($buy) && !empty($data['Shiped'])) {
                $buy = $data['Shiped'];
            }
            $result['buy'] = self::toDate($buy);
        }

        // The warranty that ends last gives the start, the end and the description
        $maxEnd = 0;
        foreach ($warranties as $warranty) {
            $end = strtotime(trim((string) ($warranty['End'] ?? '')));
            if ($end !== false && $end > $maxEnd) {
                $maxEnd          = $end;
                $result['end']   = date('Y-m-d', $end);
                $result['start'] = self::toDate($warranty['Start'] ?? '');
                $result['info']  = trim(($warranty['Type'] ?? '') . ' - ' . ($warranty['Name'] ?? ''), ' -');
            }
        }
        if (strlen($result['info']) > 255) {
            $result['info'] = substr($result['info'], 0, 254);
        }

        return $result;
    }

    private static function toDate($value)
    {
        $time = strtotime(trim((string) $value));
        return $time === false ? '' : date('Y-m-d', $time);
    }

    public function getBuyDate($contents)
    {
        return PostImport::checkDate(self::parseWarranties($contents)['buy']);
    }

    public function getStartDate($contents)
    {
        return PostImport::checkDate(self::parseWarranties($contents)['start']);
    }

    public function getExpirationDate($contents)
    {
        return PostImport::checkDate(self::parseWarranties($contents)['end']);
    }

    public function getWarrantyInfo($contents)
    {
        return self::parseWarranties($contents)['info'];
    }
}
