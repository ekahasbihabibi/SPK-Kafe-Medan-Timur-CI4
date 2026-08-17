<?php

namespace App\Controllers;

use App\Libraries\DijkstraService;
use App\Models\CafeModel;
use Throwable;

class Cafe extends BaseController
{
    public function index()
    {
        $model = new CafeModel();

        return view('admin/kafe', [
            'cafes' => $model->orderByCodeNumber()->paginate(10),
            'nextCode' => (new CafeModel())->nextCode(),
            'pager' => $model->pager,
        ]);
    }

    public function simpan()
    {
        if (!$this->validate($this->rules())) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $model = new CafeModel();
        $data = $this->payload();

        // Kode selalu dibuat otomatis dari nomor kode terbesar yang ada.
        $data['code'] = (new CafeModel())->nextCode();

        $data = $this->withSnapData($data);
        $model->insert($data);

        return redirect()->to('/kafe')->with('success', 'Data kafe berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new CafeModel();

        $existing = $model->find($id);
        if (!$existing) {
            return redirect()->to('/kafe')->with('error', 'Data kafe tidak ditemukan.');
        }

        if (!$this->validate($this->rules())) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $data = $this->payload();

        // Kode kafe tidak diubah saat edit agar identitas K1, K2, dst. tetap stabil.
        $data['code'] = $existing['code'];

        $model->update($id, $this->withSnapData($data));

        return redirect()->to('/kafe')->with('success', 'Data kafe berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        (new CafeModel())->delete($id);

        return redirect()->to('/kafe')->with('success', 'Data kafe berhasil dihapus.');
    }

    private function payload(): array
    {
        $reviewCount = trim((string) $this->request->getPost('review_count'));
        $rating = trim((string) $this->request->getPost('rating'));
        $representativePrice = trim((string) $this->request->getPost('representative_price'));
        $digitalPayment = trim((string) $this->request->getPost('digital_payment'));

        return [
            'code' => strtoupper(trim((string) $this->request->getPost('code'))),
            'name' => trim((string) $this->request->getPost('name')),
            'category' => trim((string) $this->request->getPost('category')),
            'address' => trim((string) $this->request->getPost('address')),
            'rating' => $rating === '' ? null : (float) $rating,
            'representative_price' => $representativePrice === '' ? null : (int) $representativePrice,
            'price_basis' => trim((string) $this->request->getPost('price_basis')) ?: null,
            'price_menu' => trim((string) $this->request->getPost('price_menu')) ?: null,
            'price_source_url' => trim((string) $this->request->getPost('price_source_url')) ?: null,
            'digital_payment' => $digitalPayment === '' ? null : (int) $digitalPayment,
            'digital_payment_source' => trim((string) $this->request->getPost('digital_payment_source')) ?: null,
            'review_count' => $reviewCount === '' ? null : (int) $reviewCount,
            'review_summary' => trim((string) $this->request->getPost('review_summary')),
            'review_source' => trim((string) $this->request->getPost('review_source')),
            'latitude' => (float) $this->request->getPost('latitude'),
            'longitude' => (float) $this->request->getPost('longitude'),
            'is_published' => $this->request->getPost('is_published') ? 1 : 0,
        ];
    }

    private function rules(): array
    {
        return [
            'code' => 'permit_empty|max_length[10]',
            'name' => 'required|max_length[160]',
            'category' => 'required|max_length[80]',
            'address' => 'required',
            'rating' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[5]',
            'representative_price' => 'permit_empty|integer|greater_than_equal_to[0]',
            'price_basis' => 'permit_empty|max_length[80]',
            'price_menu' => 'permit_empty|max_length[255]',
            'price_source_url' => 'permit_empty|valid_url_strict',
            'digital_payment' => 'permit_empty|in_list[0,1]',
            'digital_payment_source' => 'permit_empty|max_length[255]',
            'review_count' => 'permit_empty|integer|greater_than_equal_to[0]',
            'review_source' => 'permit_empty|max_length[80]',
            'latitude' => 'required|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude' => 'required|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]',
        ];
    }

    private function withSnapData(array $data): array
    {
        try {
            $node = (new DijkstraService())->nearestNode(
                (float) $data['latitude'],
                (float) $data['longitude']
            );
            $data['nearest_node_id'] = $node['id'];
            $data['snap_distance_m'] = round($node['snap_distance_m'], 3);
        } catch (Throwable) {
            $data['nearest_node_id'] = null;
            $data['snap_distance_m'] = null;
        }

        return $data;
    }
}
