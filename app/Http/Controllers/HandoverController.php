<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ActivityLogService;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\InventoryService;
use Illuminate\Http\Request;

/**
 * Serah terima aset (handover) â€” data resmi disimpan di API assets_rs.
 *
 * Alur mengikuti pm-it lama: form memilih PIC baru dari `db_user`, lalu
 * `POST /assets/{id}/handovers` ke API. Riwayat dan lampiran dibaca dari API
 * (token tidak pernah dikirim ke browser).
 */
class HandoverController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ActivityLogService $activityLogger,
    ) {}

    public function index(Request $request, Asset $asset)
    {
        if (! $asset->external_id) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'Aset ini belum tertaut ke master assets_rs sehingga belum memiliki riwayat serah terima.');
        }

        $result = $this->inventory->handovers($asset->external_id, [
            'page' => (int) $request->input('page', 1),
            'per_page' => (int) $request->input('per_page', 10),
        ]);

        return view('handovers.index', [
            'asset' => $asset,
            'handovers' => $result['rows'],
            'meta' => $result['meta'],
            'error' => $result['error'],
        ]);
    }

    public function create(Asset $asset)
    {
        if (! $asset->external_id) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'Aset ini belum tertaut ke master assets_rs sehingga serah terima tidak dapat dibuat.');
        }

        $options = $this->inventory->handoverOptions();

        return view('handovers.create', [
            'asset' => $asset,
            'options' => $options,
        ]);
    }

    public function store(Request $request, Asset $asset)
    {
        if (! $asset->external_id) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'Aset ini belum tertaut ke master assets_rs sehingga serah terima tidak dapat dibuat.');
        }

        $data = $request->validate([
            'to_user_id' => ['required', 'integer'],
            'handover_date' => ['required', 'date'],
            'location_id' => ['nullable', 'integer'],
            'condition_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'attachment.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
        ]);

        try {
            $response = $this->inventory->createHandover(
                $asset->external_id,
                $data,
                $request->file('attachment')
            );
        } catch (AssetsApiException $e) {
            $message = 'Serah terima gagal: '.$e->getMessage();

            if ($e->errors !== []) {
                $message .= ' ('.implode(' ', array_values($e->errors)).')';
            }

            return back()->withInput()->with('error', $message);
        }

        $number = $response['data']['document_number'] ?? null;

        $this->activityLogger->log($asset, 'handover', [
            'external_id' => $asset->external_id,
            'document_number' => $number,
            'to_user_id' => $data['to_user_id'],
            'handover_date' => $data['handover_date'],
            'notes' => $data['notes'] ?? null,
        ], 'Serah terima '.($number ?: $asset->asset_code).' dibuat lewat assets_rs');

        return redirect()->route('assets.show', $asset)
            ->with('success', $number
                ? 'Serah terima '.$number.' berhasil dibuat.'
                : 'Serah terima berhasil dibuat.');
    }

    /**
     * Unduh lampiran serah terima melalui proxy agar kredensial API tetap di server.
     */
    public function attachment(int|string $handover)
    {
        try {
            $file = $this->inventory->handoverAttachment($handover);
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        $filename = $file['filename'] ?: 'lampiran-serah-terima-'.$handover;
        $filename = preg_replace('/[^\w.\-]+/', '_', $filename) ?: 'lampiran.pdf';

        return response($file['contents'], 200, [
            'Content-Type' => $file['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
