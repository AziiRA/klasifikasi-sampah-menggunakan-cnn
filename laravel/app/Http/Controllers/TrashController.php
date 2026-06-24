<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TrashController extends Controller
{
    public function showForm()
    {
        return view('trash.form');
    }

    public function predict(Request $request)
    {
        // Validasi: batasi tipe gambar umum (termasuk format kamera HP seperti HEIC/HEIF)
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,webp,heic,heif|max:4096',
        ]);

        $image = $request->file('image');

        $apiBase = config('services.flask.base_url');

        if (empty($apiBase)) {
            return back()
                ->withErrors('Konfigurasi server model (FLASK) belum diset.')
                ->withInput();
        }

        $endpointMb = rtrim($apiBase, '/') . '/predict/mobilenet';
        $endpointRn = rtrim($apiBase, '/') . '/predict/resnet';

        // Baca file sekali, kirim ke dua endpoint
        $fileContents = file_get_contents($image->getRealPath());
        $fileName     = $image->getClientOriginalName();
        $mimeType     = $image->getMimeType();

        try {
            // Jalankan dua request ke Flask secara paralel dengan timeout
            $responses = Http::timeout(10)->pool(function ($pool) use ($endpointMb, $endpointRn, $fileContents, $fileName) {
                return [
                    $pool->as('mobilenet')->attach('image', $fileContents, $fileName)->post($endpointMb),
                    $pool->as('resnet')->attach('image', $fileContents, $fileName)->post($endpointRn),
                ];
            });

            /** @var \Illuminate\Http\Client\Response|null $responseMb */
            $responseMb = $responses['mobilenet'] ?? null;
            /** @var \Illuminate\Http\Client\Response|null $responseRn */
            $responseRn = $responses['resnet'] ?? null;

            if (
                !$responseMb ||
                !$responseRn ||
                $responseMb->failed() ||
                $responseRn->failed()
            ) {
                return back()
                    ->withErrors('Gagal memproses gambar di server model. Silakan coba lagi beberapa saat.')
                    ->withInput();
            }

            $dataMb = $responseMb->json() ?? [];
            $dataRn = $responseRn->json() ?? [];
        } catch (\Throwable $e) {
            // Bisa ditambahkan logging jika diperlukan
            // \Log::error('Gagal memanggil Flask API', ['error' => $e->getMessage()]);

            return back()
                ->withErrors('Terjadi kesalahan saat menghubungi server model. Silakan coba lagi.')
                ->withInput();
        }

        // Gambar untuk ditampilkan di view
        $imgData = base64_encode($fileContents);
        $imgSrc  = 'data:' . $mimeType . ';base64,' . $imgData;

        // Siapkan data yang sudah dimapping agar Blade lebih bersih
        $viewData = [
            'mobilenet' => $this->mapPredictionToViewData($dataMb, 'MobileNetV3-Large'),
            'resnet'    => $this->mapPredictionToViewData($dataRn, 'ResNet50'),
            'image_src' => $imgSrc,
        ];

        return view('trash.result', [
            'result_mb' => $dataMb,
            'result_rn' => $dataRn,
        ] + $viewData);
    }

    /**
     * Mapping data hasil prediksi ke struktur yang siap dipakai di view.
     */
    protected function mapPredictionToViewData(array $rawResult, string $defaultModelName): array
    {
        $rawClass   = $rawResult['predicted_class'] ?? 'unknown';
        $confidence = isset($rawResult['confidence'])
            ? round($rawResult['confidence'] * 100, 2)
            : null;

        $modelName  = $rawResult['model'] ?? $defaultModelName;
        $rawLower   = strtolower((string) $rawClass);

        $label = 'Tidak diketahui';
        $badge = 'secondary';
        $icon  = 'fa-question-circle';
        $edu   = 'Label tidak dikenali.';

        if (in_array($rawLower, ['o', 'organik'], true)) {
            $label = 'Organik';
            $badge = 'success';
            $icon  = 'fa-leaf';
            $edu   = 'Sampah organik: cocok untuk kompos atau tempat sampah hijau.';
        } elseif (in_array($rawLower, ['a', 'anorganik'], true)) {
            $label = 'Anorganik';
            $badge = 'info';
            $icon  = 'fa-recycle';
            $edu   = 'Sampah anorganik: sebaiknya didaur ulang atau ke bank sampah.';
        }

        $progressClass = 'bg-danger';
        if ($confidence !== null) {
            if ($confidence >= 80) {
                $progressClass = 'bg-success';
            } elseif ($confidence >= 60) {
                $progressClass = 'bg-warning';
            }
        }

        return [
            'model_name'     => $modelName,
            'label'          => $label,
            'badge_class'    => $badge,
            'icon_class'     => $icon,
            'education_text' => $edu,
            'confidence'     => $confidence,
            'progress_class' => $progressClass,
            'metadata'       => $rawResult['model_metadata'] ?? [],
            'inference_time' => $rawResult['inference_time_ms'] ?? null,
        ];
    }
}