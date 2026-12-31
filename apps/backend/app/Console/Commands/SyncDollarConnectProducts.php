<?php

namespace App\Console\Commands;

use App\Services\DollarConnectProductMapper;
use App\Services\DollarConnectService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Webkul\Attribute\Models\AttributeFamily;
use Webkul\Category\Models\Category;
use Webkul\Core\Models\Channel;
use Webkul\Inventory\Models\InventorySource;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductInventory;
use Webkul\Product\Repositories\ProductRepository;

class SyncDollarConnectProducts extends Command
{
    protected $signature = 'dollar:sync-products {--dry-run : Fetch and map products without writing to the database}';

    protected $description = 'Import or update products from Dollar Connect API into Bagisto';

    public function handle(
        DollarConnectService $service,
        DollarConnectProductMapper $mapper,
        ProductRepository $productRepository
    ): int {
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Fetching items, stock status, and stock details from Dollar Connect...');

        $items = $service->fetchItems();
        $stockStatusRows = $service->fetchStockStatus();
        $stockDetailRows = $service->fetchStockDetails();

        $statusByCode = [];
        foreach ($stockStatusRows as $row) {
            if (isset($row['mastercode1'])) {
                $statusByCode[(string) $row['mastercode1']] = $row;
            }
        }

        $detailByCode = [];
        foreach ($stockDetailRows as $row) {
            if (isset($row['code'])) {
                $detailByCode[(string) $row['code']] = $row;
            }
        }

        $this->info(sprintf(
            'Fetched %d items, %d stock status rows, %d stock detail rows.',
            count($items),
            count($statusByCode),
            count($detailByCode)
        ));

        if ($dryRun) {
            $sample = array_slice($items, 0, 5);
            $rows = array_map(function ($item) use ($mapper, $statusByCode, $detailByCode) {
                $code = (string) ($item['code'] ?? '');
                $mapped = $mapper->map($item, $statusByCode[$code] ?? null, $detailByCode[$code] ?? null);

                return [
                    $mapped['sku'],
                    $mapped['name'],
                    $mapped['price'],
                    $mapped['qty'],
                    $mapped['unit'] ?? '-',
                    $mapped['tax_rate'] !== null ? $mapped['tax_rate'].'%' : '-',
                ];
            }, $sample);

            $this->table(['SKU', 'Name', 'Price (Est.)', 'Qty', 'Unit', 'GST'], $rows);
            $this->info('Dry run complete. No database changes made.');

            return self::SUCCESS;
        }

        $attributeFamily = AttributeFamily::first();
        $channel = Channel::first();
        $inventorySource = InventorySource::first();
        $rootCategory = Category::first();

        if (! $attributeFamily || ! $channel || ! $inventorySource) {
            $this->error('Missing required Bagisto defaults (attribute family, channel, or inventory source). Run php artisan db:seed first.');

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $failed = 0;

        foreach ($items as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code === '') {
                continue;
            }

            $mapped = $mapper->map($item, $statusByCode[$code] ?? null, $detailByCode[$code] ?? null);

            try {
                $existing = Product::where('sku', $mapped['sku'])->first();

                if ($existing) {
                    $updateData = [
                        'channel' => $channel->code,
                        'locale' => $channel->default_locale?->code ?? 'en',
                        'name' => $mapped['name'],
                        'short_description' => $mapped['short_description'],
                        'status' => 1,
                        'inventories' => [
                            $inventorySource->id => $mapped['qty'],
                        ],
                    ];

                    if ($mapped['price'] > 0) {
                        $updateData['price'] = $mapped['price'];
                    }

                    $productRepository->update($updateData, $existing->id);
                    $updated++;
                } else {
                    DB::transaction(function () use ($productRepository, $attributeFamily, $channel, $inventorySource, $rootCategory, $mapped) {
                        $product = $productRepository->create([
                            'type' => 'simple',
                            'attribute_family_id' => $attributeFamily->id,
                            'sku' => $mapped['sku'],
                        ]);

                        $data = [
                            'channel' => $channel->code,
                            'locale' => $channel->default_locale?->code ?? 'en',
                            'sku' => $mapped['sku'],
                            'name' => $mapped['name'],
                            'url_key' => $mapped['url_key'],
                            'short_description' => $mapped['short_description'],
                            'description' => $mapped['short_description'],
                            'price' => $mapped['price'],
                            'weight' => 1,
                            'status' => 1,
                            'visible_individually' => 1,
                            'guest_checkout' => 1,
                            'channels' => [$channel->id],
                            'inventories' => [
                                $inventorySource->id => $mapped['qty'],
                            ],
                        ];

                        if ($rootCategory) {
                            $data['categories'] = [$rootCategory->id];
                        }

                        $productRepository->update($data, $product->id);

                        ProductInventory::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'inventory_source_id' => $inventorySource->id,
                                'vendor_id' => 0,
                            ],
                            [
                                'qty' => $mapped['qty'],
                            ]
                        );
                    });

                    $created++;
                }
            } catch (Throwable $e) {
                $failed++;
                $this->warn(sprintf('Failed [%s] %s: %s', $mapped['sku'], $mapped['name'], $e->getMessage()));
            }
        }

        $this->info(sprintf('Sync complete: created=%d updated=%d failed=%d', $created, $updated, $failed));

        if ($created > 0 || $updated > 0) {
            $this->info('Reindexing product flat table...');
            $this->call('indexer:index', ['--type' => ['flat']]);
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
