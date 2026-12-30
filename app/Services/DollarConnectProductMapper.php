<?php

namespace App\Services;

use Illuminate\Support\Str;

class DollarConnectProductMapper
{
    /**
     * Map a Dollar Connect item record plus optional stockStatus/stockDetail records
     * into a normalized array ready for Bagisto product creation/update.
     *
     * Note: Dollar Connect does not expose explicit MRP/selling price, images, or
     * descriptions. Price defaults to unit stock valuation (bal / qty) when positive,
     * otherwise 0 so it can be refined in Bagisto Admin.
     */
    public function map(array $item, ?array $stockStatus = null, ?array $stockDetail = null): array
    {
        $code = (string) ($item['code'] ?? '');
        $name = trim((string) ($item['name'] ?? ($stockDetail['iname'] ?? ($stockStatus['itemname'] ?? "Item {$code}"))));
        $sku = 'DC-'.$code;

        $qty = $stockDetail['BalQty_2']
            ?? $stockStatus['mainqty']
            ?? 0;

        $qty = is_numeric($qty) ? max(0, (int) round((float) $qty)) : 0;

        $valuation = $stockDetail['Balamt_2']
            ?? $stockStatus['bal']
            ?? 0;

        $unitPrice = 0.0;
        if ($qty > 0 && is_numeric($valuation) && (float) $valuation > 0) {
            $unitPrice = round(((float) $valuation) / $qty, 2);
        }

        $unit = $stockDetail['unit'] ?? $stockStatus['unit'] ?? null;
        $taxRate = isset($stockDetail['Tax_rate']) && is_numeric($stockDetail['Tax_rate'])
            ? (float) $stockDetail['Tax_rate']
            : null;
        $groupName = $stockDetail['parentname'] ?? $stockStatus['parentgrpname'] ?? null;

        $slugBase = Str::slug($name);
        $urlKey = ($slugBase !== '' ? $slugBase : 'product').'-'.$code;

        return [
            'erp_code' => $code,
            'sku' => $sku,
            'name' => $name,
            'url_key' => $urlKey,
            'price' => $unitPrice,
            'qty' => $qty,
            'unit' => $unit,
            'tax_rate' => $taxRate,
            'group_name' => $groupName,
            'short_description' => trim(implode(' | ', array_filter([
                $groupName ? "Group: {$groupName}" : null,
                $unit ? "Unit: {$unit}" : null,
                $taxRate !== null ? "GST: {$taxRate}%" : null,
                "ERP Code: {$code}",
            ]))),
        ];
    }
}
