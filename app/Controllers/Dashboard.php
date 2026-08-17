<?php

namespace App\Controllers;

use App\Models\AdminModel;
use App\Models\CafeMenuModel;
use App\Models\CafeModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $cafes = (new CafeModel())->orderByCodeNumber()->findAll();
        $published = array_values(array_filter(
            $cafes,
            static fn (array $cafe): bool => (bool) ($cafe['is_published'] ?? false)
        ));
        $ratings = array_values(array_filter(
            array_column($published, 'rating'),
            static fn ($value): bool => $value !== null
        ));
        $prices = array_values(array_filter(
            array_map(static fn (array $cafe) => $cafe['representative_price'] ?? null, $published),
            static fn ($value): bool => $value !== null && (int) $value > 0
        ));

        $digitalYes = 0;
        $digitalNo = 0;
        $digitalUnknown = 0;
        $restaurantCount = 0;
        $cafeBeverageCount = 0;

        foreach ($published as $cafe) {
            $digital = $cafe['digital_payment'] ?? null;
            if ($digital === null || $digital === '') {
                $digitalUnknown++;
            } elseif ((int) $digital === 1) {
                $digitalYes++;
            } else {
                $digitalNo++;
            }

            if (strcasecmp((string) ($cafe['price_basis'] ?? ''), 'Makanan utama') === 0) {
                $restaurantCount++;
            } else {
                $cafeBeverageCount++;
            }
        }

        $menuCount = 0;
        try {
            $menuCount = (new CafeMenuModel())->countAll();
        } catch (\Throwable) {
            // Tabel menu tersedia setelah migration 2026-08-11 dijalankan.
        }

        return view('admin/dashboard', [
            'cafes' => $cafes,
            'total' => count($cafes),
            'published' => count($published),
            'averageRating' => $ratings === [] ? 0 : array_sum($ratings) / count($ratings),
            'averagePrice' => $prices === [] ? 0 : array_sum($prices) / count($prices),
            'adminCount' => (new AdminModel())->countAll(),
            'menuCount' => $menuCount,
            'digitalYes' => $digitalYes,
            'digitalNo' => $digitalNo,
            'digitalUnknown' => $digitalUnknown,
            'restaurantCount' => $restaurantCount,
            'cafeBeverageCount' => $cafeBeverageCount,
        ]);
    }
}
