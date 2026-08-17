<?php

namespace App\Controllers;

use App\Models\CafeModel;
use App\Models\CafeReviewModel;

class Review extends BaseController
{
    public function index()
    {
        $cafes = (new CafeModel())->orderByCodeNumber()->findAll();
        $reviewRows = (new CafeReviewModel())
            ->where('is_visible', 1)
            ->orderBy('cafe_id', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $reviewsByCafe = [];
        foreach ($reviewRows as $review) {
            $reviewsByCafe[(string) $review['cafe_id']][] = $review;
        }

        return view('admin/ulasan', [
            'cafes' => $cafes,
            'reviewsByCafe' => $reviewsByCafe,
        ]);
    }

    public function save()
    {
        $cafeId = (int) $this->request->getPost('cafe_id');
        $topCount = (int) $this->request->getPost('top_count');
        $cafe = (new CafeModel())->find($cafeId);

        if (!$cafe) {
            return redirect()->to('/ulasan')->with('error', 'Pilih kafe yang valid.');
        }

        if (!in_array($topCount, [3, 5], true)) {
            return redirect()->to('/ulasan')->with('error', 'Jumlah ulasan teratas harus 3 atau 5.');
        }

        $aliases = (array) $this->request->getPost('reviewer_alias');
        $ratings = (array) $this->request->getPost('review_rating');
        $comments = (array) $this->request->getPost('comment');
        $dates = (array) $this->request->getPost('observed_at');
        $sources = (array) $this->request->getPost('source');

        $rows = [];
        for ($i = 0; $i < $topCount; $i++) {
            $comment = trim((string) ($comments[$i] ?? ''));
            $ratingRaw = trim((string) ($ratings[$i] ?? ''));
            $alias = trim((string) ($aliases[$i] ?? ''));
            $source = trim((string) ($sources[$i] ?? ''));
            $date = trim((string) ($dates[$i] ?? ''));

            if ($comment === '') {
                return redirect()->to('/ulasan')->with(
                    'error',
                    'Komentar ulasan ke-' . ($i + 1) . ' wajib diisi.'
                );
            }

            if ($ratingRaw !== '') {
                if (!is_numeric($ratingRaw)) {
                    return redirect()->to('/ulasan')->with(
                        'error',
                        'Rating ulasan ke-' . ($i + 1) . ' harus berupa angka.'
                    );
                }

                $rating = (float) $ratingRaw;
                if ($rating < 0 || $rating > 5) {
                    return redirect()->to('/ulasan')->with(
                        'error',
                        'Rating ulasan ke-' . ($i + 1) . ' harus antara 0 sampai 5.'
                    );
                }
            } else {
                $rating = null;
            }

            $rows[] = [
                'cafe_id' => $cafeId,
                'reviewer_alias' => $alias !== '' ? mb_substr($alias, 0, 80) : 'Pengguna Gojek',
                'rating' => $rating,
                'comment' => $comment,
                'observed_at' => $date !== '' ? $date : null,
                'source' => $source !== '' ? mb_substr($source, 0, 80) : 'Gojek/GoFood',
                'is_visible' => 1,
            ];
        }

        $db = db_connect();
        $db->transStart();
        $reviewModel = new CafeReviewModel();
        $reviewModel->where('cafe_id', $cafeId)->delete();
        $reviewModel->insertBatch($rows);
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->to('/ulasan')->with('error', 'Ulasan gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to('/ulasan')->with(
            'success',
            $topCount . ' ulasan teratas untuk ' . $cafe['name'] . ' berhasil disimpan.'
        );
    }
}
