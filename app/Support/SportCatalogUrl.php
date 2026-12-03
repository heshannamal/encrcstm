<?php

declare(strict_types=1);

namespace App\Support;

final class SportCatalogUrl
{
    public static function forSport(int $sportId): string
    {
        return config('site.sport_catalog_url').'?'.http_build_query([
            'selectedCategory' => 5,
            'selectedGender' => 'All',
            'selectedSport' => $sportId,
            'selectedStyle' => 0,
        ]);
    }
}
