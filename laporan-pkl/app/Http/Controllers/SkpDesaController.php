<?php

namespace App\Http\Controllers;

use App\Services\SkpDesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SkpDesaController extends Controller
{
    public function __construct(private SkpDesaService $service) {}

    public function index(): View
    {
        return view('update-skp-desa', [
            'title' => 'Update Indikator SKP Desa',
            'isConfigured' => $this->service->isConfigured(),
        ]);
    }

    public function regions(Request $request): JsonResponse
    {
        if (!$this->service->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Integrasi Spreadsheet SKP Desa belum dikonfigurasi (SKP_DESA_SCRIPT_URL kosong).',
            ], 503);
        }

        try {
            $data = $this->service->getRegions($request->boolean('refresh'));

            return response()->json([
                'success' => true,
                ...$data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function row(Request $request): JsonResponse
    {
        if (!$this->service->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Integrasi Spreadsheet SKP Desa belum dikonfigurasi (SKP_DESA_SCRIPT_URL kosong).',
            ], 503);
        }

        $validated = $request->validate([
            'rowIndex' => ['required', 'integer', 'min:2'],
        ]);

        try {
            $data = $this->service->getRow((int) $validated['rowIndex']);

            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function updateRow(Request $request): JsonResponse
    {
        if (!$this->service->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Integrasi Spreadsheet SKP Desa belum dikonfigurasi (SKP_DESA_SCRIPT_URL kosong).',
            ], 503);
        }

        $validated = $request->validate([
            'rowIndex' => ['required', 'integer', 'min:2'],
            'kabupaten' => ['required', 'string', 'max:150'],
            'kecamatan' => ['required', 'string', 'max:150'],
            'desa' => ['required', 'string', 'max:150'],
            'updates' => ['nullable', 'array'],
            'confirmNoChanges' => ['sometimes', 'boolean'],
        ]);

        $updates = $validated['updates'] ?? [];
        $confirmNoChanges = (bool) ($validated['confirmNoChanges'] ?? false);

        if (!$confirmNoChanges && count($updates) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal harus ada 1 perubahan kolom yang dikirim.',
            ], 422);
        }

        foreach (array_keys($updates) as $colKey) {
            if (is_numeric($colKey) && in_array((int) $colKey, SkpDesaService::LOCKED_COLUMNS, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kolom identitas wilayah (Kabupaten, Kode Kecamatan, Kecamatan, Kode Desa, dan Nama Desa) dikunci dan tidak boleh diubah.',
                ], 422);
            }
        }

        try {
            $result = $this->service->updateRow(
                (int) $validated['rowIndex'],
                (string) $validated['kabupaten'],
                (string) $validated['kecamatan'],
                (string) $validated['desa'],
                $updates,
                $confirmNoChanges
            );

            return response()->json($result);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}
