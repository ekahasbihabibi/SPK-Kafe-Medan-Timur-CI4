<?php

namespace App\Controllers;

use App\Libraries\DijkstraService;
use App\Models\CafeModel;
use Throwable;

class Coordinate extends BaseController
{
    public function index()
    {
        $model = new CafeModel();

        return view('admin/koordinat', [
            'cafes' => $model->orderByCodeNumber()->paginate(15),
            'pager' => $model->pager,
        ]);
    }

    public function update(int $id)
    {
        $model = new CafeModel();
        $cafe = $model->find($id);

        if (!$cafe) {
            return redirect()->to('/koordinat')->with('error', 'Data kafe tidak ditemukan.');
        }

        if (!$this->validate([
            'latitude' => 'required|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude' => 'required|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]',
        ])) {
            return redirect()->to('/koordinat')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $latitude = (float) $this->request->getPost('latitude');
        $longitude = (float) $this->request->getPost('longitude');
        $data = [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];

        try {
            $node = (new DijkstraService())->nearestNode($latitude, $longitude);
            $data['nearest_node_id'] = $node['id'];
            $data['snap_distance_m'] = round($node['snap_distance_m'], 3);
        } catch (Throwable) {
            $data['nearest_node_id'] = null;
            $data['snap_distance_m'] = null;
        }

        $model->update($id, $data);

        return redirect()->to('/koordinat')->with(
            'success',
            'Koordinat ' . $cafe['name'] . ' berhasil diperbarui.'
        );
    }
}
