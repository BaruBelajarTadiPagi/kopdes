<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MistrapService
{
    public function __construct(
        protected string $baseUrl,
        protected ?string $apiKey,
        protected string $model,
        protected int $timeout = 120,
    ) {}

    public static function make(): self
    {
        return new self(
            rtrim((string) config('services.mistrap.base_url'), '/'),
            config('services.mistrap.api_key'),
            (string) config('services.mistrap.model', 'pixtral-12b-2409'),
            (int) config('services.mistrap.timeout', 120),
        );
    }

    /**
     * Extract Kartu Keluarga data from a photo of the document using the vision model.
     *
     * @return array{nomor_kk: ?string, kepala_keluarga: ?string, alamat: ?string, anggota: array<int, array{nik: ?string, nama: ?string, hubungan: ?string}>, quality: array{jelas: bool, kurang_jelas: bool, alasan: ?string}}
     */
    public function extractKartuKeluarga(UploadedFile $photo): array
    {
        $mime = $photo->getMimeType() ?: 'image/jpeg';
        $base64 = base64_encode((string) file_get_contents($photo->getRealPath()));
        $dataUri = "data:{$mime};base64,{$base64}";

        $prompt = <<<'PROMPT'
Anda adalah asisten yang membaca foto dokumen Kartu Keluarga (KK) Indonesia.
Ekstrak data dari gambar dan kembalikan HANYA satu objek JSON (tanpa penjelasan, tanpa markdown) dengan skema persis berikut:
{
  "nomor_kk": string 16 digit atau null,
  "kepala_keluarga": string atau null,
  "alamat": string atau null,
  "anggota": [
    { "nik": string 16 digit atau null, "nama": string atau null, "hubungan": string atau null }
  ],
  "kualitas_foto": { "jelas": boolean, "kurang_jelas": boolean, "alasan": string atau null }
}
Aturan:
- Sertakan semua anggota keluarga yang tercantum pada KK, termasuk kepala keluarga (hubungan "Kepala Keluarga").
- "alamat" diisi alamat lengkap pada KK (gabungkan alamat, RT/RW, kelurahan/desa, kecamatan, kabupaten/kota, provinsi, kode pos jika ada).
- Jangan mengarang data; gunakan null jika tidak terbaca.
- Pertahankan angka NIK/Nomor KK persis seperti tertulis.
- "kualitas_foto": nilai "jelas"=true hanya jika teks dokumen terbaca dengan baik; set "kurang_jelas"=true jika foto buram/blur, gelap, berbayang, terpotong, miring, atau sulit dibaca; isi "alasan" singkat dalam Bahasa Indonesia atau null.
PROMPT;

        $payload = [
            'model' => $this->model,
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                ],
            ]],
        ];

        $response = Http::withToken((string) $this->apiKey)
            ->acceptJson()
            ->timeout($this->timeout)
            ->post($this->baseUrl.'/chat/completions', $payload);

        if ($response->failed()) {
            throw new RuntimeException($this->formatApiError($response->status(), $response->body()));
        }

        $content = (string) data_get($response->json(), 'choices.0.message.content', '');

        return $this->parseExtraction($content);
    }

    /**
     * Build a concise, safe error message. Avoid dumping huge HTML (e.g. Cloudflare challenge pages).
     */
    protected function formatApiError(int $status, string $body): string
    {
        $trimmed = trim($body);
        $lower = strtolower($trimmed);

        // Cloudflare bot-protection / HTML challenge page instead of an API JSON response.
        if (str_starts_with($lower, '<!doctype html') || str_starts_with($lower, '<html') || str_contains($lower, 'just a moment') || str_contains($lower, 'challenge-platform')) {
            return "Mistrap API error ($status): endpoint tidak merespons sebagai API (kemungkinan diblokir Cloudflare / base URL salah). Periksa MISTRAP_BASE_URL (mis. https://api.mistral.ai/v1).";
        }

        // Prefer structured JSON error detail when available.
        $json = json_decode($trimmed, true);
        if (is_array($json)) {
            $detail = $json['message'] ?? $json['error'] ?? $json['detail'] ?? null;
            if (is_string($detail) && $detail !== '') {
                return "Mistrap API error ($status): ".mb_substr($detail, 0, 500);
            }
            if (is_array($detail)) {
                return 'Mistrap API error ('.$status.'): '.mb_substr(json_encode($detail), 0, 500);
            }
        }

        $max = 500;
        $snippet = mb_substr($trimmed, 0, $max);
        if (mb_strlen($trimmed) > $max) {
            $snippet .= '…';
        }

        return "Mistrap API error ($status): ".($snippet !== '' ? $snippet : '(empty response)');
    }

    /**
     * Parse model output into a normalized structure. Tolerates markdown fences / surrounding text.
     */
    protected function parseExtraction(string $content): array
    {
        $json = trim($content);

        // Strip ```json ... ``` fences if present
        if (preg_match('/```(?:json)?\s*(.*?)```/is', $json, $m)) {
            $json = trim($m[1]);
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            // Fallback: grab the first {...} block
            if (preg_match('/\{.*\}/s', $content, $m) && ($data = json_decode($m[0], true)) === null) {
                $data = null;
            }
        }

        if (! is_array($data)) {
            throw new RuntimeException('Gagal membaca output JSON dari model AI.');
        }

        $anggota = [];
        foreach ((array) ($data['anggota'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $nama = $this->cleanString($row['nama'] ?? null);
            $nik = $this->cleanDigits($row['nik'] ?? null);
            if ($nama === null && $nik === null) {
                continue;
            }
            $anggota[] = [
                'nik' => $nik,
                'nama' => $nama,
                'hubungan' => $this->cleanString($row['hubungan'] ?? null),
            ];
        }

        return [
            'nomor_kk' => $this->cleanDigits($data['nomor_kk'] ?? null),
            'kepala_keluarga' => $this->cleanString($data['kepala_keluarga'] ?? null),
            'alamat' => $this->cleanString($data['alamat'] ?? null),
            'anggota' => $anggota,
            'quality' => $this->normalizeQuality($data['kualitas_foto'] ?? ($data['quality'] ?? null)),
        ];
    }

    /**
     * @return array{jelas: bool, kurang_jelas: bool, alasan: ?string}
     */
    protected function normalizeQuality(mixed $value): array
    {
        if (! is_array($value)) {
            // No quality info from the model: assume usable but not asserted clear.
            return ['jelas' => true, 'kurang_jelas' => false, 'alasan' => null];
        }

        $jelas = filter_var($value['jelas'] ?? true, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        $kurangJelas = filter_var($value['kurang_jelas'] ?? false, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        $kurangJelas = $kurangJelas ?? ! ($jelas ?? true);
        $jelas = $jelas ?? ! $kurangJelas;

        return [
            'jelas' => (bool) $jelas,
            'kurang_jelas' => (bool) $kurangJelas || ! (bool) $jelas,
            'alasan' => $this->cleanString($value['alasan'] ?? ($value['reason'] ?? null)),
        ];
    }

    protected function cleanString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function cleanDigits(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }
}
