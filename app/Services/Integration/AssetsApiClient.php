<?php

namespace App\Services\Integration;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien API master aset (aplikasi assets_rs).
 *
 * Semua operasi tulis (POST/PUT/DELETE) hanya diimplementasikan; pengujian
 * terhadap server produksi dilakukan oleh admin.
 */
class AssetsApiClient
{
    private string $baseUrl;

    private string $username;

    private string $password;

    private int $timeout;

    public function __construct(
        ?string $baseUrl = null,
        ?string $username = null,
        ?string $password = null,
        ?int $timeout = null
    ) {
        $this->baseUrl = rtrim($baseUrl ?? (string) config('services.assets_api.url'), '/');
        $this->username = $username ?? (string) config('services.assets_api.username');
        $this->password = $password ?? (string) config('services.assets_api.password');
        $this->timeout = $timeout ?? (int) config('services.assets_api.timeout', 10);
    }

    public function isConfigured(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    public function webUrl(): string
    {
        return rtrim((string) config('services.assets_api.web_url'), '/');
    }

    public function assetWebUrl(int|string $externalId): string
    {
        return $this->webUrl().'/fixed-assets/'.rawurlencode((string) $externalId);
    }

    public function listAssets(array $params = []): array
    {
        return $this->request('GET', '/assets', ['query' => $this->clean($params)]);
    }

    /**
     * Daftar aset khusus satu tipe (mis. `komputer`).
     */
    public function listAssetsByType(int|string $type, array $params = []): array
    {
        return $this->request(
            'GET',
            '/assets/tipe/'.rawurlencode((string) $type),
            ['query' => $this->clean($params)]
        );
    }

    public function getAsset(int|string $externalId): array
    {
        return $this->request('GET', '/assets/'.rawurlencode((string) $externalId));
    }

    /**
     * Detail aset yang dipastikan termasuk tipe tertentu.
     */
    public function getAssetByType(int|string $type, int|string $externalId): array
    {
        return $this->request(
            'GET',
            '/assets/tipe/'.rawurlencode((string) $type).'/'.rawurlencode((string) $externalId)
        );
    }

    public function createAsset(array $payload): array
    {
        return $this->request('POST', '/assets', ['json' => $payload]);
    }

    public function updateAsset(int|string $externalId, array $payload): array
    {
        return $this->request('PUT', '/assets/'.rawurlencode((string) $externalId), ['json' => $payload]);
    }

    public function deleteAsset(int|string $externalId): array
    {
        return $this->request('DELETE', '/assets/'.rawurlencode((string) $externalId));
    }

    public function options(): array
    {
        return $this->request('GET', '/master/options');
    }

    public function handoverOptions(): array
    {
        return $this->request('GET', '/handover-options');
    }

    public function listHandovers(int|string $externalId, array $params = []): array
    {
        return $this->request('GET', '/assets/'.rawurlencode((string) $externalId).'/handovers', ['query' => $this->clean($params)]);
    }

    public function listAllHandovers(array $params = []): array
    {
        return $this->request('GET', '/handovers', ['query' => $this->clean($params)]);
    }

    public function createHandover(int|string $externalId, array $payload, $attachment = null): array
    {
        $options = ['json' => $payload];

        if ($attachment) {
            // API menerima multipart saat ada lampiran (mengikuti implementasi pm-it lama).
            $options = ['multipart' => $this->multipart($payload, $attachment)];
        }

        return $this->request('POST', '/assets/'.rawurlencode((string) $externalId).'/handovers', $options);
    }

    /**
     * Ambil lampiran serah terima (biner) memakai Basic Auth yang sama.
     *
     * @return array{contents: string, content_type: string, filename: ?string}
     */
    public function downloadHandoverAttachment(int|string $handoverId): array
    {
        if (! $this->isConfigured()) {
            throw new AssetsApiException('Username/password API assets_rs belum diisi (ASSETS_API_USERNAME / ASSETS_API_PASSWORD).', 503);
        }

        $url = $this->baseUrl.'/handovers/'.rawurlencode((string) $handoverId).'/attachment';

        try {
            $response = Http::withBasicAuth($this->username, $this->password)
                ->timeout($this->timeout)
                ->withHeaders(['Accept' => '*/*'])
                ->get($url);
        } catch (Throwable $e) {
            throw new AssetsApiException('Tidak dapat menghubungi API assets_rs: '.$e->getMessage(), 502, null, [], $e);
        }

        if ($response->failed()) {
            $json = $response->json();
            $status = $response->status() >= 400 && $response->status() < 500 ? $response->status() : 502;

            throw new AssetsApiException(
                is_array($json) && isset($json['message'])
                    ? (string) $json['message']
                    : 'Lampiran tidak dapat diambil (HTTP '.$response->status().').',
                $status,
                is_array($json) ? $json : null
            );
        }

        $disposition = (string) $response->header('Content-Disposition');
        $filename = null;

        if ($disposition !== '' && preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', $disposition, $matches)) {
            $filename = rawurldecode(trim($matches[1], '"'));
        }

        return [
            'contents' => $response->body(),
            'content_type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'filename' => $filename,
        ];
    }

    public function listUsers(array $params = []): array
    {
        return $this->request('GET', '/users', ['query' => $this->clean($params)]);
    }

    public function listUnits(): array
    {
        return $this->request('GET', '/units');
    }

    public function syncUsers(): array
    {
        return $this->request('POST', '/sync/users', ['json' => (object) []]);
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $options = []): array
    {
        if (! $this->isConfigured()) {
            throw new AssetsApiException('Username/password API assets_rs belum diisi (ASSETS_API_USERNAME / ASSETS_API_PASSWORD).', 503);
        }

        $url = $this->baseUrl.$path;

        try {
            $response = Http::withBasicAuth($this->username, $this->password)
                ->timeout($this->timeout)
                ->acceptJson()
                ->send($method, $url, $options);
        } catch (Throwable $e) {
            throw new AssetsApiException('Tidak dapat menghubungi API assets_rs: '.$e->getMessage(), 502, null, [], $e);
        }

        return $this->parse($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function parse(Response $response): array
    {
        $json = $response->json();

        if ($response->serverError() || $response->status() >= 500) {
            $message = is_array($json) && isset($json['message'])
                ? (string) $json['message']
                : 'API assets_rs menolak permintaan (HTTP '.$response->status().').';

            throw new AssetsApiException($message, 502, is_array($json) ? $json : null);
        }

        if ($response->failed()) {
            $message = is_array($json) && isset($json['message'])
                ? (string) $json['message']
                : 'API assets_rs menolak permintaan (HTTP '.$response->status().').';

            $errors = [];
            if (is_array($json) && isset($json['errors']) && is_array($json['errors'])) {
                foreach ($json['errors'] as $key => $values) {
                    $errors[$key] = is_array($values) ? (string) ($values[0] ?? '') : (string) $values;
                }
            }

            $status = $response->status() >= 400 && $response->status() < 500
                ? $response->status()
                : 502;

            throw new AssetsApiException($message, $status, is_array($json) ? $json : null, $errors);
        }

        if (! is_array($json)) {
            throw new AssetsApiException('Respons API assets_rs tidak valid (bukan JSON).', 502);
        }

        if (($json['success'] ?? true) === false) {
            throw new AssetsApiException(
                (string) ($json['message'] ?? 'Permintaan ke assets_rs gagal.'),
                502,
                $json
            );
        }

        return $json;
    }

    /**
     * @return array<string, mixed>
     */
    private function clean(array $params): array
    {
        return array_filter($params, static function ($value) {
            return ! ($value === null || $value === '');
        });
    }

    /**
     * Susun payload multipart: field biasa + satu file lampiran.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function multipart(array $payload, $attachment): array
    {
        $parts = [];

        foreach ($payload as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $parts[] = ['name' => $name, 'contents' => (string) $value];
        }

        $parts[] = [
            'name' => 'attachment',
            'contents' => fopen($attachment->getRealPath(), 'r'),
            'filename' => $attachment->getClientOriginalName(),
            'headers' => ['Content-Type' => $attachment->getMimeType() ?: 'application/octet-stream'],
        ];

        return $parts;
    }
}
