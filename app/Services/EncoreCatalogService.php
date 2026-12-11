<?php

declare(strict_types=1);

namespace App\Services;

final class EncoreCatalogService
{
    public const STYLES = [
        11 => 'Tops',
        8 => 'Shorts & Skirts',
        9 => 'Socks',
        2 => 'Pants & Sweats',
        7 => 'Hoodies & Fleece',
        1 => 'Bags',
        17 => 'Hats',
        5 => 'Outerwear',
        3 => 'Underwear & Bras',
        23 => 'Compression Bottoms',
        22 => 'Compression Tops',
        21 => 'Compression & Leggings',
        20 => 'Game Uniforms',
    ];

    public function __construct(private readonly EncoreProductService $products)
    {
    }

    /**
     * Only catalog-visible products are used on /catalog and /sports/{sport}.
     * Sport filtering is performed by the catalog API; this service groups the
     * resulting products for the existing frontend views.
     *
     * @return array<int, array{cat:string,items:array<int,array<string,mixed>>}>
     */
    public function groups(int $sportId, array $filters = []): array
    {
        return $this->groupProducts(
            $this->products->visibleCatalogProducts($sportId, $filters),
            $sportId,
            $filters
        );
    }

    public function salesChannelGroups(int $sportId, array $filters = []): array
    {
        return $this->groupProducts(
            $this->products->products($sportId, $filters),
            $sportId,
            $filters
        );
    }

    private function groupProducts(array $products, int $sportId, array $filters): array
    {
        $groups = [];
        $groupStyleIds = [];

        foreach ($products as $raw) {
            $productId = data_get($raw, 'id') ?? data_get($raw, 'sub_product_id');
            if (!is_numeric($productId) || (int) $productId < 1) {
                continue;
            }
            $productId = (int) $productId;

            $raw['_sport_id'] = $sportId;
            $card = $this->products->card($raw);

            $relations = data_get($raw, 'product_details.product_categories')
                ?? data_get($raw, 'productDetails.productCategories')
                ?? [];

            if (is_array($relations) && !array_is_list($relations)) {
                $relations = [$relations];
            }

            $relatedCategory = null;
            $relatedId = null;

            foreach (is_array($relations) ? $relations : [] as $relation) {
                if (!is_array($relation)) {
                    continue;
                }

                // Do not overwrite $productId with the category ID.
                $categoryId = data_get($relation, 'product_category_id')
                    ?? data_get($relation, 'categories.id')
                    ?? data_get($relation, 'category.id')
                    ?? data_get($relation, 'id');

                $categoryName = data_get($relation, 'category_name')
                    ?? data_get($relation, 'product_category_name')
                    ?? data_get($relation, 'categories.product_category_name')
                    ?? data_get($relation, 'categories.name')
                    ?? data_get($relation, 'category.name')
                    ?? data_get($relation, 'name');

                if ($categoryId !== null || filled($categoryName)) {
                    $relatedId = $categoryId;
                    $relatedCategory = $categoryName;
                    break;
                }
            }

            $styleId = data_get($raw, 'product_style_id')
                ?? data_get($raw, 'style_id')
                ?? data_get($raw, 'style.id')
                ?? data_get($raw, 'product_style.id')
                ?? $relatedId;

            $category = data_get($raw, 'style_name')
                ?? data_get($raw, 'product_style_name')
                ?? data_get($raw, 'style.name')
                ?? data_get($raw, 'product_style.name')
                ?? $relatedCategory
                ?? data_get($raw, 'category_name')
                ?? (self::STYLES[(int) $styleId] ?? 'Other Products');

            $category = trim((string) $category);
            if ($category === '') {
                $category = 'Other Products';
            }

            if (is_numeric($styleId) && (int) $styleId > 0) {
                $groupStyleIds[$category] ??= (int) $styleId;
            }

            $groups[$category][] = [
                'id' => $productId,
                'price' => $card['price'] === null ? 0.0 : (float) $card['price'],
                'n' => $card['name'],
                'p' => $card['price'] === null ? '' : (string) config('services.encore.currency_symbol', '$').$card['price'],
                'img' => $card['image'] ?: asset('images/product-placeholder.svg'),
                'colors' => $this->productColors($raw),
                'sublimatable' => $this->isSublimatable($raw),
                'u' => rtrim((string) config('services.encore.product_detail_url'), '/')
                    . '/' . $productId
                    . '?' . http_build_query([
                        'type' => 'sub_product',
                        'selectedGender' => $filters['gender'] ?? 'All',
                        'selectedCategory' => $filters['category'] ?? 5,
                        'selectedSport' => $sportId,
                        'selectedStyle' => $filters['style'] ?? 0,
                    ]),
            ];
        }

        // Prefer the provider's style ID; use the known label only when no ID is supplied.
        $priority = array_flip(array_keys(self::STYLES));
        $rank = static function (string $category) use ($groupStyleIds, $priority): int {
            if (isset($groupStyleIds[$category])) {
                return $priority[$groupStyleIds[$category]] ?? PHP_INT_MAX;
            }
            foreach (self::STYLES as $id => $name) {
                if (strcasecmp($category, $name) === 0) {
                    return $priority[$id];
                }
            }

            return PHP_INT_MAX;
        };

        uksort($groups, static fn ($a, $b) => $rank((string) $a) <=> $rank((string) $b));

        $result = [];
        foreach ($groups as $category => $items) {
            $result[] = ['cat' => $category, 'items' => $items];
        }

        return $result;
    }

    private function productColors(array $product): array
    {
        $paths = [
            'display_product_colors',
            'product_display_detail.product_colors',
            'product_details.product_colors',
            'productDetails.productColors',
            'product_colors',
            'available_colors',
            'colors',
            'color_variants',
            'relatedFabric.0.fabric_detail.colors',
            'related_fabric.0.fabric_detail.colors',
            'product_details.relatedFabric.0.fabric_detail.colors',
        ];

        $colors = [];
        foreach ($paths as $path) {
            $values = data_get($product, $path);
            if (is_string($values)) {
                $decoded = json_decode($values, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $values = $decoded;
                }
            }
            if (!is_array($values)) {
                continue;
            }
            if (!array_is_list($values)) {
                $values = [$values];
            }
            foreach ($values as $value) {
                if (is_string($value)) {
                    $hex = $value;
                } elseif (is_array($value)) {
                    $hex = data_get($value, 'code')
                        ?? data_get($value, 'hex')
                        ?? data_get($value, 'color_hex')
                        ?? data_get($value, 'hex_code')
                        ?? data_get($value, 'color.hex')
                        ?? data_get($value, 'color.color_hex')
                        ?? data_get($value, 'pantone.hex_code');
                } else {
                    continue;
                }
                if (!is_string($hex)) {
                    continue;
                }
                $hex = strtoupper(ltrim(trim($hex), '#'));
                if (!preg_match('/^(?:[0-9A-F]{3}|[0-9A-F]{6})$/D', $hex)) {
                    continue;
                }
                if (strlen($hex) === 3) {
                    $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
                }
                $colors['#'.$hex] = '#'.$hex;
            }
        }

        return array_slice(array_values($colors), 0, 8);
    }

    private function isSublimatable(array $product): bool
    {
        foreach (['relatedEmbellishments', 'related_embellishments', 'product_details.product_embellishments'] as $path) {
            $embellishments = data_get($product, $path, []);
            foreach (is_array($embellishments) ? $embellishments : [] as $embellishment) {
                if (!is_array($embellishment)) {
                    continue;
                }
                $name = data_get($embellishment, 'embellishment_name')
                    ?? data_get($embellishment, 'name')
                    ?? data_get($embellishment, 'embellishment.name');
                if (is_string($name) && stripos($name, 'sublimation') !== false) {
                    return true;
                }
            }
        }
        return false;
    }
}
