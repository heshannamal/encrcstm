<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\EncoreProductService;
use App\Services\EncoreCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ShoppingController extends Controller
{
    public function __construct(private EncoreProductService $products) {}

    public function catalog(Request $request, EncoreCatalogService $catalog)
    {
        $filters = [
            'selectedCategory' => $request->integer('selectedCategory', 2),
            'selectedGender' => (string) $request->query('selectedGender', 'All'),
            'selectedSport' => $request->integer('selectedSport', 18),
            'selectedStyle' => $request->integer('selectedStyle', 0),
        ];

        $items = collect();
        $grouped = collect();
        $error = null;

        $categories = [];
        $styles = [];
        foreach (EncoreCatalogService::STYLES as $id => $name) {
            $styles[] = ['id' => $id, 'product_category_name' => $name];
        }

        try {
            $sportGroups = $catalog->salesChannelGroups((int) $filters['selectedSport'], [
                'category' => $filters['selectedCategory'],
                'gender' => $filters['selectedGender'],
                'style' => $filters['selectedStyle'],
            ]);

            $search = mb_strtolower(trim((string) $request->query('search', '')));
            foreach ($sportGroups as $group) {
                $category = trim((string) ($group['cat'] ?? 'Other Products'));
                foreach ($group['items'] ?? [] as $card) {
                    $id = (int) ($card['id'] ?? 0);
                    $name = (string) ($card['n'] ?? 'Product');
                    if ($id <= 0 || ($search !== '' && !str_contains(mb_strtolower($name), $search))) {
                        continue;
                    }

                    $items->push([
                        'id' => $id,
                        'name' => $name,
                        'price' => (float) ($card['price'] ?? 0),
                        'price_formatted' => (string) ($card['p'] ?? ''),
                        'images' => [($card['img'] ?? null) ?: asset('images/product-placeholder.svg')],
                        'colors' => $card['colors'] ?? [],
                        'sublimatable' => (bool) ($card['sublimatable'] ?? false),
                        'category' => $category,
                    ]);
                }
            }

            $sort = $request->query('sort');
            if ($sort === 'price_asc') {
                $items = $items->sortBy('price')->values();
            } elseif ($sort === 'price_desc') {
                $items = $items->sortByDesc('price')->values();
            } elseif ($sort === 'name') {
                $items = $items->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
            }

            // Product sorting must not change the order of the style sections.
            $groupedItems = $items->groupBy('category');
            $grouped = collect($sportGroups)
                ->map(fn ($group) => trim((string) ($group['cat'] ?? 'Other Products')))
                ->unique()
                ->filter(fn ($category) => $groupedItems->has($category))
                ->mapWithKeys(fn ($category) => [$category => $groupedItems->get($category)]);
        } catch (Throwable $exception) {
            Log::error('Shop catalog failed while using sales channel service', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'filters' => $filters,
            ]);
            $error = 'Products are temporarily unavailable. Please try again.';
        }

        return view('shop.catalog', compact('items', 'grouped', 'filters', 'categories', 'styles', 'error'));
    }

    public function product(int $id)
    {
        $response = $this->products->product($id, salesChannel: true);
        abort_unless(($response['success'] ?? false) && is_array($response['data'] ?? null), 404, 'Product not found.');

        $product = $this->products->normalizeProduct($response['data']);
        $optionsResponse = $this->products->options($id);
        $options = [
            'sizes' => $optionsResponse['sizes'] ?? data_get($optionsResponse, 'data.sizes', []),
            'colors' => $optionsResponse['colors'] ?? data_get($optionsResponse, 'data.colors', []),
            'combinations' => $optionsResponse['combinations'] ?? data_get($optionsResponse, 'data.combinations', []),
        ];

        foreach (['sizes', 'colors', 'combinations'] as $key) {
            $options[$key] = is_array($options[$key]) ? array_values($options[$key]) : [];
        }

        return view('shop.product', compact('product', 'options'));
    }
}
