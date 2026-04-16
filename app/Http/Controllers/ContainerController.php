<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ContainerController extends Controller
{
    private $jsonPath = 'dummy_containers.json';

    private function getData()
    {
        if (!Storage::exists($this->jsonPath)) {
            $initialData = [
                [
                    'container_id' => 'GD12345',
                    'waste_type' => 'Plastic',
                    'weight_kg' => 500,
                    'status' => 'Active',
                    'tracking_logs' => [
                        ['location' => 'Gudang GD', 'timestamp' => now()->toDateTimeString(), 'description' => 'Menerima kontainer']
                    ]
                ]
            ];
            Storage::put($this->jsonPath, json_encode($initialData));
        }
        return json_decode(Storage::get($this->jsonPath), true);
    }

    private function saveData($data)
    {
        Storage::put($this->jsonPath, json_encode($data));
    }

    public function index()
    {
        return response()->json($this->getData(), 200);
    }

    public function store(Request $request)
    {
        $data = $this->getData();

        $isUnique = !collect($data)->contains('container_id', $request->container_id);

        $validator = Validator::make($request->all(), [
            'container_id' => ['required', 'string', 'regex:/^[A-Za-z]{2}[0-9]{5}$/'],
            'waste_type' => ['required', 'string'],
            'weight_kg' => ['required', 'numeric', 'min:10', 'max:5000'],
        ]);

        if ($validator->fails() || !$isUnique) {
            $errors = $validator->errors()->toArray();
            if (!$isUnique) $errors['container_id'][] = 'Container ID sudah ada.';
            return response()->json(['errors' => $errors], 422); 
        }

        // Kondisi Chemical -> Weight limit 1000
        if (strtolower($request->waste_type) === 'chemical' && $request->weight_kg > 1000) {
            return response()->json([
                'errors' => ['weight_kg' => ['Waste Type Chemical, berat tidak boleh lebih dari 1000.']]
            ], 422);
        }

        $kodeGudang = strtoupper(substr($request->container_id, 0, 2));
        $newContainer = [
            'container_id' => strtoupper($request->container_id),
            'waste_type' => $request->waste_type,
            'weight_kg' => $request->weight_kg,
            'status' => 'Active',
            'tracking_logs' => [
                ['location' => 'Gudang ' . $kodeGudang, 'timestamp' => now()->toDateTimeString(), 'description' => 'Kontainer didaftarkan.']
            ]
        ];

        array_push($data, $newContainer);
        $this->saveData($data);

        return response()->json(['message' => 'Berhasil disimpan', 'data' => $newContainer], 201); // 201 sukses simpan
    }

    public function archive($id)
    {
        $data = $this->getData();
        $found = false;

        foreach ($data as &$container) {
            if ($container['container_id'] === $id) {
                $container['status'] = 'Archived';
                $lastLog = end($container['tracking_logs']);
                $lokasi = $lastLog ? $lastLog['location'] : 'Lokasi Unknown';
                
                $container['tracking_logs'][] = [
                    'location' => $lokasi,
                    'timestamp' => now()->toDateTimeString(),
                    'description' => 'Status kontainer diubah menjadi Archived.'
                ];

                $found = true;
                break;
            }
        }

        if (!$found) return response()->json(['message' => 'Data tidak ditemukan'], 404);

        $this->saveData($data);
        return response()->json(['message' => 'Status diubah ke Archived'], 200);
    }

    public function destroy($id)
    {
        $data = $this->getData();
        $filteredData = array_filter($data, function($container) use ($id) {
            return $container['container_id'] !== $id;
        });

        if (count($data) === count($filteredData)) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $this->saveData(array_values($filteredData));
        return response()->json(['message' => 'Data dihapus'], 200);
    }

    public function search(Request $request)
    {
        $data = collect($this->getData());

        if ($request->has('type')) {
            $data = $data->where('waste_type', $request->type);
        }

        if ($request->has('min_weight')) {
            $data = $data->where('weight_kg', '>=', $request->min_weight);
        }

        return response()->json($data->values(), 200);
    }

    public function logs($id)
    {
        $data = collect($this->getData());
        $container = $data->firstWhere('container_id', $id);

        if (!$container) return response()->json(['message' => 'Data tidak ditemukan'], 404);

        return response()->json($container['tracking_logs'], 200);
    }
}