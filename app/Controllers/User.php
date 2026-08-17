<?php

namespace App\Controllers;

use App\Models\CafeMenuModel;
use App\Models\CafeModel;
use Throwable;

class User extends BaseController
{
    public function index()
    {
        $cafes = $this->publishedCafes();
        $menuCounts = $this->menuCountsByCafe();
        $cheapestMenus = $this->cheapestMenusByCafe($cafes);

        foreach ($cafes as &$cafe) {
            $code = $this->normalizeCafeCode((string) ($cafe['code'] ?? ''));
            $cafe['menu_count'] = $menuCounts[$code] ?? 0;
            $cafe['cheapest_menu'] = $cheapestMenus[$code] ?? null;
        }
        unset($cafe);

        $ratings = array_values(array_filter(
            array_column($cafes, 'rating'),
            static fn ($value): bool => $value !== null
        ));
        $prices = array_values(array_filter(
            array_map(static fn (array $cafe) => $cafe['representative_price'] ?? null, $cafes),
            static fn ($value): bool => $value !== null && (int) $value > 0
        ));
        $digitalAvailable = count(array_filter(
            $cafes,
            static fn (array $cafe): bool => isset($cafe['digital_payment']) && (int) $cafe['digital_payment'] === 1
        ));
        $categories = [];

        foreach ($cafes as $cafe) {
            $category = $cafe['category'] ?: 'Lainnya';
            $categories[$category] = ($categories[$category] ?? 0) + 1;
        }

        arsort($categories);

        $data = [
            'cafes' => $cafes,
            'total' => count($cafes),
            'totalMenus' => array_sum(array_map(static fn (array $cafe): int => (int) ($cafe['menu_count'] ?? 0), $cafes)),
            'averageRating' => $ratings === []
                ? 0
                : array_sum($ratings) / count($ratings),
            'averagePrice' => $prices === [] ? 0 : array_sum($prices) / count($prices),
            'digitalAvailable' => $digitalAvailable,
            'categories' => $categories,
        ];

        return view('user/index', $data);
    }

    public function menu()
    {
        $cafes = $this->publishedCafes();
        $publishedCodes = array_values(array_filter(array_map(
            fn (array $cafe): string => $this->normalizeCafeCode((string) ($cafe['code'] ?? '')),
            $cafes
        )));

        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'cafe_code' => $this->normalizeCafeCode((string) $this->request->getGet('cafe_code')),
            'category' => trim((string) $this->request->getGet('category')),
            'max_price' => max(0, (int) $this->request->getGet('max_price')),
        ];

        $menus = [];
        $categories = [];
        $pager = null;
        $totalMenus = 0;
        $totalCafeMenus = 0;
        $minimumPrice = 0;
        $maximumPrice = 0;
        $menuDatabaseAvailable = true;
        $selectedCafeRecommendation = null;

        try {
            if ($publishedCodes !== []) {
                $model = $this->applyPublicMenuFilters(new CafeMenuModel(), $publishedCodes, $filters);
                $menus = $model
                    ->orderByCafeCode()
                    ->orderBy('price', 'ASC')
                    ->orderBy('category', 'ASC')
                    ->orderBy('menu_name', 'ASC')
                    ->paginate(24);
                $pager = $model->pager;

                $categoryRows = (new CafeMenuModel())
                    ->select('category')
                    ->whereIn('cafe_code', $publishedCodes)
                    ->where('category IS NOT NULL', null, false)
                    ->where('category !=', '')
                    ->groupBy('category')
                    ->orderBy('category', 'ASC')
                    ->findAll();
                $categories = array_values(array_filter(array_column($categoryRows, 'category')));

                $totalMenus = (new CafeMenuModel())
                    ->whereIn('cafe_code', $publishedCodes)
                    ->countAllResults();

                $cafeCountRow = (new CafeMenuModel())
                    ->select('COUNT(DISTINCT cafe_code) AS total', false)
                    ->whereIn('cafe_code', $publishedCodes)
                    ->first();
                $totalCafeMenus = (int) ($cafeCountRow['total'] ?? 0);

                $minPriceRow = (new CafeMenuModel())
                    ->selectMin('price')
                    ->whereIn('cafe_code', $publishedCodes)
                    ->first();
                $maxPriceRow = (new CafeMenuModel())
                    ->selectMax('price')
                    ->whereIn('cafe_code', $publishedCodes)
                    ->first();
                $minimumPrice = (int) ($minPriceRow['price'] ?? 0);
                $maximumPrice = (int) ($maxPriceRow['price'] ?? 0);

                if ($filters['cafe_code'] !== '') {
                    $recommendations = (new CafeMenuModel())
                        ->cheapestRecommendationsByCafe([$filters['cafe_code']]);
                    $selectedCafeRecommendation = $recommendations[$filters['cafe_code']] ?? null;
                }
            }
        } catch (Throwable) {
            // Halaman publik tetap dapat dibuka jika tabel menu belum dimigrasikan.
            $menuDatabaseAvailable = false;
        }

        return view('user/menu_kafe', [
            'title' => 'Daftar Menu Kafe',
            'menus' => $menus,
            'pager' => $pager,
            'cafes' => $cafes,
            'categories' => $categories,
            'filters' => $filters,
            'totalMenus' => $totalMenus,
            'totalCafeMenus' => $totalCafeMenus,
            'minimumPrice' => $minimumPrice,
            'maximumPrice' => $maximumPrice,
            'menuDatabaseAvailable' => $menuDatabaseAvailable,
            'selectedCafeRecommendation' => $selectedCafeRecommendation,
        ]);
    }

    public function peta()
    {
        return view('user/peta_kafe', [
            'cafes' => $this->publishedCafes(),
        ]);
    }

    public function kafeTerdekat()
    {
        $cafes = $this->publishedCafes();
        $cheapestMenus = $this->cheapestMenusByCafe($cafes);
        foreach ($cafes as &$cafe) {
            $code = $this->normalizeCafeCode((string) ($cafe['code'] ?? ''));
            $cafe['cheapest_menu'] = $cheapestMenus[$code] ?? null;
        }
        unset($cafe);

        $categories = array_values(array_unique(array_filter(
            array_column($cafes, 'category')
        )));
        sort($categories);

        return view('user/kafe_terdekat', [
            'cafes' => $cafes,
            'categories' => $categories,
        ]);
    }

    public function apiKafe()
    {
        return $this->response->setJSON([
            'cafes' => $this->publishedCafes(),
        ]);
    }

    public function searchKafe()
    {
        $query = trim((string) $this->request->getGet('q'));
        $model = new CafeModel();
        $model->where('is_published', 1);

        if ($query !== '') {
            $model->groupStart()
                ->like('name', $query)
                ->orLike('category', $query)
                ->orLike('address', $query)
                ->groupEnd();
        }

        return $this->response->setJSON([
            'cafes' => $model->orderByCodeNumber()->findAll(),
        ]);
    }

    private function applyPublicMenuFilters(CafeMenuModel $model, array $publishedCodes, array $filters): CafeMenuModel
    {
        $model->whereIn('cafe_code', $publishedCodes);

        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('menu_name', $filters['q'])
                ->orLike('description', $filters['q'])
                ->orLike('category', $filters['q'])
                ->orLike('cafe_name', $filters['q'])
                ->groupEnd();
        }

        if ($filters['cafe_code'] !== '') {
            $model->where('cafe_code', $filters['cafe_code']);
        }

        if ($filters['category'] !== '') {
            $model->where('category', $filters['category']);
        }

        if ($filters['max_price'] > 0) {
            $model->where('price <=', $filters['max_price']);
        }

        return $model;
    }

    private function menuCountsByCafe(): array
    {
        try {
            $rows = (new CafeMenuModel())
                ->select('cafe_code, COUNT(*) AS total', false)
                ->groupBy('cafe_code')
                ->findAll();
        } catch (Throwable) {
            return [];
        }

        $counts = [];
        foreach ($rows as $row) {
            $counts[$this->normalizeCafeCode((string) ($row['cafe_code'] ?? ''))] = (int) ($row['total'] ?? 0);
        }

        return $counts;
    }

    private function cheapestMenusByCafe(array $cafes): array
    {
        $codes = array_values(array_filter(array_map(
            fn (array $cafe): string => $this->normalizeCafeCode((string) ($cafe['code'] ?? '')),
            $cafes
        )));

        if ($codes === []) {
            return [];
        }

        try {
            return (new CafeMenuModel())->cheapestRecommendationsByCafe($codes);
        } catch (Throwable) {
            return [];
        }
    }

    private function publishedCafes(): array
    {
        return (new CafeModel())
            ->where('is_published', 1)
            ->orderByCodeNumber()
            ->findAll();
    }

    private function normalizeCafeCode(string $code): string
    {
        $code = trim($code);
        if ($code === '') {
            return '';
        }

        if (preg_match('/^K0*(\d+)$/i', $code, $matches)) {
            return 'K' . (int) $matches[1];
        }

        return strtoupper($code);
    }
}
