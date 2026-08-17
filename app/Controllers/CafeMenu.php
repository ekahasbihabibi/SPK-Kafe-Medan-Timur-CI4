<?php

namespace App\Controllers;

use App\Models\CafeMenuModel;

class CafeMenu extends BaseController
{
    public function index()
    {
        $model = new CafeMenuModel();
        $query = trim((string) $this->request->getGet('q'));
        $cafeCode = trim((string) $this->request->getGet('cafe_code'));
        if ($cafeCode !== '') {
            $cafeCode = $this->normalizeCafeCode($cafeCode);
        }
        $category = trim((string) $this->request->getGet('category'));

        if ($query !== '') {
            $model->groupStart()
                ->like('menu_name', $query)
                ->orLike('description', $query)
                ->orLike('cafe_name', $query)
                ->orLike('cafe_code', $query)
                ->groupEnd();
        }

        if ($cafeCode !== '') {
            $model->where('cafe_code', $cafeCode);
        }

        if ($category !== '') {
            $model->where('category', $category);
        }

        $cafes = (new CafeMenuModel())
            ->select('cafe_code, cafe_name')
            ->groupBy('cafe_code, cafe_name')
            ->orderByCafeCode()
            ->findAll();

        $categoryRows = (new CafeMenuModel())
            ->select('category')
            ->where('category IS NOT NULL', null, false)
            ->where('category !=', '')
            ->groupBy('category')
            ->orderBy('category', 'ASC')
            ->findAll();

        $statsModel = new CafeMenuModel();
        $totalMenus = $statsModel->countAll();
        $minPriceRow = (new CafeMenuModel())->selectMin('price')->first();
        $maxPriceRow = (new CafeMenuModel())->selectMax('price')->first();

        return view('admin/menu_kafe', [
            'menus' => $model->orderByCafeCode()->orderBy('category', 'ASC')->orderBy('menu_name', 'ASC')->paginate(25),
            'pager' => $model->pager,
            'cafes' => $cafes,
            'categories' => array_values(array_filter(array_column($categoryRows, 'category'))),
            'filters' => [
                'q' => $query,
                'cafe_code' => $cafeCode,
                'category' => $category,
            ],
            'totalMenus' => $totalMenus,
            'totalCafeMenus' => count($cafes),
            'minimumPrice' => (int) ($minPriceRow['price'] ?? 0),
            'maximumPrice' => (int) ($maxPriceRow['price'] ?? 0),
        ]);
    }

    public function simpan()
    {
        if (!$this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new CafeMenuModel())->insert($this->payload());

        return redirect()->to('/menu-kafe')->with('success', 'Menu kafe berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new CafeMenuModel();
        if (!$model->find($id)) {
            return redirect()->to('/menu-kafe')->with('error', 'Menu tidak ditemukan.');
        }

        if (!$this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model->update($id, $this->payload());

        return redirect()->to('/menu-kafe')->with('success', 'Menu kafe berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        (new CafeMenuModel())->delete($id);

        return redirect()->to('/menu-kafe')->with('success', 'Menu kafe berhasil dihapus.');
    }

    private function payload(): array
    {
        return [
            'cafe_code' => $this->normalizeCafeCode((string) $this->request->getPost('cafe_code')),
            'cafe_name' => trim((string) $this->request->getPost('cafe_name')),
            'category' => trim((string) $this->request->getPost('category')) ?: null,
            'menu_name' => trim((string) $this->request->getPost('menu_name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'price' => (int) $this->request->getPost('price'),
            'source_url' => trim((string) $this->request->getPost('source_url')) ?: null,
            'source_status' => trim((string) $this->request->getPost('source_status')) ?: 'Manual',
        ];
    }

    private function rules(): array
    {
        return [
            'cafe_code' => 'required|max_length[10]',
            'cafe_name' => 'required|max_length[190]',
            'category' => 'permit_empty|max_length[160]',
            'menu_name' => 'required|max_length[255]',
            'price' => 'required|integer|greater_than_equal_to[0]',
            'source_url' => 'permit_empty|valid_url_strict',
            'source_status' => 'permit_empty|max_length[40]',
        ];
    }

    private function normalizeCafeCode(string $code): string
    {
        if (preg_match('/^K0*(\d+)$/i', trim($code), $matches)) {
            return 'K' . (int) $matches[1];
        }

        return strtoupper(trim($code));
    }
}
