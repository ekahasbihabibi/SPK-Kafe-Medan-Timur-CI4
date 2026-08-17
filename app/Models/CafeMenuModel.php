<?php

namespace App\Models;

use CodeIgniter\Model;

class CafeMenuModel extends Model
{
    protected $table = 'cafe_menus';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'cafe_code',
        'cafe_name',
        'category',
        'menu_name',
        'description',
        'price',
        'source_url',
        'source_status',
    ];

    public function orderByCafeCode(string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this->orderBy(
            'CAST(SUBSTRING(cafe_code, 2) AS UNSIGNED)',
            $direction,
            false
        );
    }

    /**
     * Ambil satu rekomendasi menu termurah untuk setiap kode kafe.
     * Item non-konsumsi yang jelas (mis. kartu ucapan/merchandise) dilewati
     * bila masih ada item menu lain pada kafe yang sama.
     */
    public function cheapestRecommendationsByCafe(array $cafeCodes = []): array
    {
        $query = new self();
        $query->select('id, cafe_code, cafe_name, category, menu_name, description, price');

        if ($cafeCodes !== []) {
            $query->whereIn('cafe_code', array_values(array_unique(array_filter(array_map(
                fn ($code): string => $this->normalizeCafeCode((string) $code),
                $cafeCodes
            )))));
        }

        $rows = $query
            ->orderBy('price', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $fallback = [];
        $recommended = [];

        foreach ($rows as $row) {
            $code = $this->normalizeCafeCode((string) ($row['cafe_code'] ?? ''));
            if ($code === '') {
                continue;
            }

            if (!isset($fallback[$code])) {
                $fallback[$code] = $row;
            }

            if (!isset($recommended[$code]) && !$this->isClearlyNonConsumable($row)) {
                $recommended[$code] = $row;
            }
        }

        foreach ($fallback as $code => $row) {
            if (!isset($recommended[$code])) {
                $recommended[$code] = $row;
            }
        }

        return $recommended;
    }

    private function isClearlyNonConsumable(array $row): bool
    {
        $text = strtolower(trim(
            (string) ($row['category'] ?? '') . ' ' . (string) ($row['menu_name'] ?? '')
        ));

        $category = strtolower(trim((string) ($row['category'] ?? '')));
        $menuName = strtolower(trim((string) ($row['menu_name'] ?? '')));

        if (preg_match(
            '/kartu\s*ucapan|greeting\s*card|merchandise|souvenir|packaging|kemasan|paper\s*bag|cutlery|alat\s*makan|lilin\s*ulang\s*tahun/',
            $text
        )) {
            return true;
        }

        if (preg_match('/^(additional|tambahan|add[ -]?on|topping|extras?)$/', $category)) {
            return true;
        }

        return (bool) preg_match('/^(sambal|cabe saset|cabai saset|es kosong)$/', $menuName);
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
