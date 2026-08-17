<?php

namespace App\Controllers;

use App\Libraries\DijkstraService;
use App\Models\CafeModel;
use App\Models\CafeMenuModel;
use RuntimeException;
use Throwable;

class RoutingController extends BaseController
{
    public function dijkstra()
    {
        $input = $this->request->getJSON(true) ?? [];

        if (
            !isset($input['lat'], $input['lng'])
            || !is_numeric($input['lat'])
            || !is_numeric($input['lng'])
        ) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['error' => 'Koordinat lokasi awal belum valid.']);
        }

        $latitude = (float) $input['lat'];
        $longitude = (float) $input['lng'];

        if (
            $latitude < -90
            || $latitude > 90
            || $longitude < -180
            || $longitude > 180
        ) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['error' => 'Koordinat lokasi awal berada di luar rentang.']);
        }

        $minimumRating = isset($input['min_rating'])
            && $input['min_rating'] !== ''
            ? (float) $input['min_rating']
            : null;
        $maximumPrice = isset($input['max_price'])
            && $input['max_price'] !== ''
            ? (int) $input['max_price']
            : null;
        $digitalPayment = isset($input['digital_payment'])
            && $input['digital_payment'] !== ''
            ? (int) $input['digital_payment']
            : null;
        $category = trim((string) ($input['category'] ?? ''));

        $model = new CafeModel();
        $model->where('is_published', 1);

        if ($minimumRating !== null) {
            $model->where('rating >=', $minimumRating);
        }

        if ($maximumPrice !== null) {
            $model->where('representative_price IS NOT NULL', null, false)
                ->where('representative_price <=', $maximumPrice);
        }

        if ($digitalPayment !== null && in_array($digitalPayment, [0, 1], true)) {
            $model->where('digital_payment', $digitalPayment);
        }

        if ($category !== '') {
            $model->where('category', $category);
        }

        try {
            $cafes = $model->orderByCodeNumber()->findAll();
            $codes = array_values(array_filter(array_map(
                fn (array $cafe): string => $this->normalizeCafeCode((string) ($cafe['code'] ?? '')),
                $cafes
            )));
            $cheapestMenus = [];
            if ($codes !== []) {
                try {
                    $cheapestMenus = (new CafeMenuModel())->cheapestRecommendationsByCafe($codes);
                } catch (Throwable) {
                    // Rute tetap dapat dihitung bila tabel menu belum tersedia.
                    $cheapestMenus = [];
                }
            }

            foreach ($cafes as &$cafe) {
                $code = $this->normalizeCafeCode((string) ($cafe['code'] ?? ''));
                $cafe['cheapest_menu'] = $cheapestMenus[$code] ?? null;
            }
            unset($cafe);

            $result = (new DijkstraService())->recommend(
                $latitude,
                $longitude,
                $cafes
            );
            $result['applied_filters'] = [
                'min_rating' => $minimumRating,
                'max_price' => $maximumPrice,
                'digital_payment' => $digitalPayment,
                'category' => $category === '' ? null : $category,
                'eligible_cafes' => count($result['alternatives']),
            ];

            return $this->response->setJSON($result);
        } catch (RuntimeException $exception) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['error' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            log_message('error', 'Dijkstra gagal: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'error' => 'Perhitungan rute gagal. Periksa database dan data graf.',
                ]);
        }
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
