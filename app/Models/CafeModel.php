<?php

namespace App\Models;

use CodeIgniter\Model;

class CafeModel extends Model
{
    protected $table = 'cafes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'code',
        'name',
        'category',
        'address',
        'rating',
        'representative_price',
        'price_basis',
        'price_menu',
        'price_source_url',
        'digital_payment',
        'digital_payment_source',
        'review_count',
        'review_summary',
        'review_source',
        'latitude',
        'longitude',
        'nearest_node_id',
        'snap_distance_m',
        'is_published',
    ];

    public function published(): self
    {
        return $this->where('is_published', 1);
    }

    /**
     * Urutkan kode kafe berdasarkan angka setelah huruf K.
     * Contoh: K1, K2, K3, ..., K10, K11.
     */
    public function orderByCodeNumber(string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this->orderBy(
            'CAST(SUBSTRING(code, 2) AS UNSIGNED)',
            $direction,
            false
        );
    }

    /**
     * Ambil kode berikutnya dari nomor kode terbesar yang sudah tersimpan.
     * Kode baru selalu melanjutkan nomor tertinggi, misalnya K20 -> K21.
     */
    public function nextCode(): string
    {
        $maxNumber = 0;

        foreach ($this->select('code')->findAll() as $row) {
            $code = trim((string) ($row['code'] ?? ''));

            if (preg_match('/^K(\d+)$/i', $code, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return 'K' . ($maxNumber + 1);
    }
}
