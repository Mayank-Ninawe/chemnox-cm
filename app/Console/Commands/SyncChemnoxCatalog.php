<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use Webkul\Attribute\Models\AttributeFamily;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Models\Channel;
use Webkul\Inventory\Models\InventorySource;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductImage;
use Webkul\Product\Models\ProductInventory;
use Webkul\Product\Repositories\ProductRepository;

class SyncChemnoxCatalog extends Command
{
    protected $signature = 'chemnox:sync-catalog {--skip-images : Do not download product images}';

    protected $description = 'Import Chemnox Crop Science categories, products, descriptions, and images from chemnox.in';

    public function handle(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository
    ): int {
        $skipImages = (bool) $this->option('skip-images');

        $attributeFamily = AttributeFamily::first();
        $channel = Channel::first();
        $inventorySource = InventorySource::first();
        $rootCategory = Category::find(1) ?? Category::first();
        $locale = $channel?->default_locale?->code ?? 'en';

        if (! $attributeFamily || ! $channel || ! $inventorySource || ! $rootCategory) {
            $this->error('Missing Bagisto defaults (attribute family, channel, inventory source, or root category).');

            return self::FAILURE;
        }

        $this->info('Fetching categories from https://chemnox.in/wp-json/wc/store/v1/products/categories ...');
        $catResp = Http::timeout(30)->get('https://chemnox.in/wp-json/wc/store/v1/products/categories', [
            'per_page' => 50,
        ]);

        if (! $catResp->successful()) {
            $this->error('Failed to fetch categories: HTTP '.$catResp->status());

            return self::FAILURE;
        }

        $categoryMap = [];
        $position = 1;

        foreach ($catResp->json() ?? [] as $remoteCat) {
            $name = html_entity_decode((string) ($remoteCat['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $slug = Str::slug((string) ($remoteCat['slug'] ?? $name));

            if ($name === '' || $slug === '') {
                continue;
            }

            $translation = CategoryTranslation::where('slug', $slug)
                ->where('locale', $locale)
                ->first();

            if ($translation) {
                $cat = Category::find($translation->category_id);
                $translation->update([
                    'name' => $name,
                    'description' => html_entity_decode((string) ($remoteCat['description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: "Chemnox {$name} solutions for crop protection.",
                    'meta_title' => "{$name} - Chemnox Crop Science",
                ]);
            } else {
                $cat = $categoryRepository->create([
                    'position' => $position,
                    'status' => 1,
                    'display_mode' => 'products_and_description',
                    'parent_id' => $rootCategory->id,
                    'locale' => $locale,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => html_entity_decode((string) ($remoteCat['description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: "Chemnox {$name} solutions for crop protection.",
                    'meta_title' => "{$name} - Chemnox Crop Science",
                    'meta_description' => "Explore Chemnox {$name} products.",
                ]);
            }

            if ($cat) {
                $categoryMap[(int) $remoteCat['id']] = $cat->id;
                $this->line("  Category ready: {$name} (slug={$slug}, id={$cat->id})");
            }

            $position++;
        }

        $this->info('Fetching products from https://chemnox.in/wp-json/wc/store/v1/products ...');
        $remoteProducts = [];
        $page = 1;

        while (true) {
            $prodResp = Http::timeout(30)->get('https://chemnox.in/wp-json/wc/store/v1/products', [
                'per_page' => 100,
                'page' => $page,
            ]);

            if (! $prodResp->successful()) {
                $this->error("Failed to fetch products page {$page}: HTTP ".$prodResp->status());

                return self::FAILURE;
            }

            $batch = $prodResp->json() ?? [];
            if (! is_array($batch) || count($batch) === 0) {
                break;
            }

            $remoteProducts = array_merge($remoteProducts, $batch);

            if (count($batch) < 100) {
                break;
            }

            $page++;
        }

        $this->info(sprintf('Found %d remote Chemnox products.', count($remoteProducts)));

        $created = 0;
        $updated = 0;
        $imagesSaved = 0;
        $failed = 0;

        foreach ($remoteProducts as $rp) {
            $rawName = html_entity_decode((string) ($rp['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $name = trim(preg_replace('/\s+/', ' ', $rawName));
            $sku = trim((string) ($rp['sku'] ?? ''));

            if ($sku === '') {
                $sku = 'CNX-WP-'.($rp['id'] ?? Str::random(6));
            }

            $slug = Str::slug((string) ($rp['slug'] ?? $name));
            if ($slug === '') {
                $slug = Str::slug($sku);
            }

            $shortDesc = html_entity_decode((string) ($rp['short_description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $desc = html_entity_decode((string) ($rp['description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (trim(strip_tags($shortDesc)) === '') {
                $shortDesc = "<p>{$name}</p>";
            }

            if (trim(strip_tags($desc)) === '') {
                $desc = $shortDesc;
            }

            $catIds = [$rootCategory->id];
            foreach ($rp['categories'] ?? [] as $rc) {
                if (isset($categoryMap[(int) ($rc['id'] ?? 0)])) {
                    $catIds[] = $categoryMap[(int) $rc['id']];
                }
            }
            $catIds = array_values(array_unique($catIds));

            try {
                $existing = Product::where('sku', $sku)->first();

                if ($existing) {
                    $product = $existing;
                    $productRepository->update([
                        'channel' => $channel->code,
                        'locale' => $locale,
                        'name' => $name,
                        'url_key' => $slug,
                        'short_description' => $shortDesc,
                        'description' => $desc,
                        'status' => 1,
                        'visible_individually' => 1,
                        'featured' => 1,
                        'guest_checkout' => 1,
                        'visible_for_sales' => true,
                        'channels' => [$channel->id],
                        'categories' => $catIds,
                    ], $product->id);
                    $updated++;
                } else {
                    $product = DB::transaction(function () use ($productRepository, $attributeFamily, $channel, $inventorySource, $locale, $sku, $name, $slug, $shortDesc, $desc, $catIds) {
                        $p = $productRepository->create([
                            'type' => 'simple',
                            'attribute_family_id' => $attributeFamily->id,
                            'sku' => $sku,
                        ]);

                        $productRepository->update([
                            'channel' => $channel->code,
                            'locale' => $locale,
                            'sku' => $sku,
                            'name' => $name,
                            'url_key' => $slug,
                            'short_description' => $shortDesc,
                            'description' => $desc,
                            'price' => 0,
                            'weight' => 1,
                            'status' => 1,
                            'visible_individually' => 1,
                            'featured' => 1,
                            'guest_checkout' => 1,
                            'visible_for_sales' => true,
                            'channels' => [$channel->id],
                            'categories' => $catIds,
                            'inventories' => [
                                $inventorySource->id => 100,
                            ],
                        ], $p->id);

                        ProductInventory::updateOrCreate(
                            [
                                'product_id' => $p->id,
                                'inventory_source_id' => $inventorySource->id,
                                'vendor_id' => 0,
                            ],
                            [
                                'qty' => 100,
                            ]
                        );

                        return $p;
                    });
                    $created++;
                }

                if (! $skipImages && ! empty($rp['images'][0]['src'])) {
                    $imgUrl = (string) $rp['images'][0]['src'];
                    $ext = strtolower(pathinfo(parse_url($imgUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $ext = 'png';
                    }

                    $path = "product/{$product->id}/{$slug}.{$ext}";
                    $alreadyHas = ProductImage::where('product_id', $product->id)->where('path', $path)->exists();

                    if (! $alreadyHas) {
                        $imgResp = Http::timeout(30)->get($imgUrl);
                        if ($imgResp->successful() && strlen($imgResp->body()) > 100) {
                            Storage::disk('public')->put($path, $imgResp->body());
                            ProductImage::updateOrCreate(
                                ['product_id' => $product->id, 'path' => $path],
                                ['type' => 'images', 'position' => 1]
                            );
                            $imagesSaved++;
                        }
                    }
                }
            } catch (Throwable $e) {
                $failed++;
                $this->warn("Failed [{$sku}] {$name}: ".$e->getMessage());
            }
        }

        $this->info(sprintf(
            'Chemnox catalog sync complete: categories=%d created=%d updated=%d images=%d failed=%d',
            count($categoryMap),
            $created,
            $updated,
            $imagesSaved,
            $failed
        ));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
