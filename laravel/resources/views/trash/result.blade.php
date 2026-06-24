<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hasil Klasifikasi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #e0f7fa, #e8f5e9);
            padding: 1.5rem 0;
        }
        .result-card { max-width: 960px; }
        .preview-image { max-height: 260px; object-fit: contain; }
        @media (max-width: 576px) { .result-card { margin: 0 1rem; } }
    </style>
</head>
<body>

<div class="container">
    <div class="result-card card shadow-lg mx-auto border-0 rounded-4">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center mb-2" style="width:70px; height:70px;">
                    <i class="fa fa-microscope text-primary fs-3"></i>
                </div>
                <h2 class="h4 mb-1">Hasil Klasifikasi</h2>
                <p class="text-muted small mb-0">
                    Perbandingan hasil prediksi dari dua model: MobileNetV3 Large dan ResNet50.
                </p>
            </div>

            <div class="row g-4 align-items-stretch">
                {{-- Gambar --}}
                <div class="col-12 col-md-4">
                    <div class="border rounded-3 h-100 p-3 bg-white d-flex flex-column">
                        <h6 class="fw-semibold mb-2 text-center text-muted">
                            Gambar yang Anda Upload
                        </h6>
                        <div class="flex-grow-1 d-flex align-items-center justify-content-center">
                            @if(!empty($image_src))
                                <img src="{{ $image_src }}" alt="Uploaded Image" class="img-fluid preview-image rounded-3">
                            @else
                                <p class="text-muted small mb-0 text-center">Gambar tidak tersedia.</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Hasil dua model --}}
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        {{-- Kartu hasil MobileNet --}}
                        <div class="col-12">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <h6 class="fw-semibold mb-2">
                                    <i class="fa fa-brain me-1 text-primary"></i> Model: {{ $mobilenet['model_name'] ?? 'MobileNetV3-Large' }}
                                </h6>

                                <p class="mb-1 small">Prediksi:</p>
                                <h5 class="mb-2">
                                    <span class="badge bg-{{ $mobilenet['badge_class'] ?? 'secondary' }} px-3 py-2">
                                        <i class="fa {{ $mobilenet['icon_class'] ?? 'fa-question-circle' }} me-2"></i>
                                        {{ $mobilenet['label'] ?? 'Tidak diketahui' }}
                                    </span>
                                </h5>

                                @if (!empty($mobilenet['confidence']))
                                    <p class="mb-1 small fw-semibold">
                                        Keyakinan: {{ $mobilenet['confidence'] }}%
                                    </p>
                                    <div class="progress mb-2" style="height: 20px;">
                                        <div class="progress-bar {{ $mobilenet['progress_class'] ?? 'bg-danger' }}" role="progressbar"
                                             style="width: {{ $mobilenet['confidence'] }}%;"
                                             aria-valuenow="{{ $mobilenet['confidence'] }}" aria-valuemin="0" aria-valuemax="100">
                                            {{ $mobilenet['confidence'] }}%
                                        </div>
                                    </div>
                                @endif

                                <p class="small mb-0 text-muted">
                                    {{ $mobilenet['education_text'] ?? 'Label tidak dikenali.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Kartu hasil ResNet --}}
                        <div class="col-12">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <h6 class="fw-semibold mb-2">
                                    <i class="fa fa-brain me-1 text-primary"></i> Model: {{ $resnet['model_name'] ?? 'ResNet50' }}
                                </h6>

                                <p class="mb-1 small">Prediksi:</p>
                                <h5 class="mb-2">
                                    <span class="badge bg-{{ $resnet['badge_class'] ?? 'secondary' }} px-3 py-2">
                                        <i class="fa {{ $resnet['icon_class'] ?? 'fa-question-circle' }} me-2"></i>
                                        {{ $resnet['label'] ?? 'Tidak diketahui' }}
                                    </span>
                                </h5>

                                @if (!empty($resnet['confidence']))
                                    <p class="mb-1 small fw-semibold">
                                        Keyakinan: {{ $resnet['confidence'] }}%
                                    </p>
                                    <div class="progress mb-2" style="height: 20px;">
                                        <div class="progress-bar {{ $resnet['progress_class'] ?? 'bg-danger' }}" role="progressbar"
                                             style="width: {{ $resnet['confidence'] }}%;"
                                             aria-valuenow="{{ $resnet['confidence'] }}" aria-valuemin="0" aria-valuemax="100">
                                            {{ $resnet['confidence'] }}%
                                        </div>
                                    </div>
                                @endif

                                <p class="small mb-0 text-muted">
                                    {{ $resnet['education_text'] ?? 'Label tidak dikenali.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Ringkasan perbandingan kedua model --}}
<hr class="my-3">

<h6 class="fw-semibold mb-2">Perbandingan Singkat Model</h6>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr>
                <th>Aspek</th>
                <th>MobileNetV3 Large</th>
                <th>ResNet50</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Jumlah Parameter</td>
                <td>{{ number_format($mobilenet['metadata']['params'] ?? 0) }} parameter</td>
                <td>{{ number_format($resnet['metadata']['params'] ?? 0) }} parameter</td>
            </tr>
            <tr>
                <td>Ukuran Model</td>
                <td>
                    @if(!empty($mobilenet['metadata']['file_size_mb']))
                        {{ $mobilenet['metadata']['file_size_mb'] }} MB
                    @else
                        -
                    @endif
                </td>
                <td>
                    @if(!empty($resnet['metadata']['file_size_mb']))
                        {{ $resnet['metadata']['file_size_mb'] }} MB
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td>Waktu Inferensi<br><span class="text-muted small">(1 gambar)</span></td>
                <td>
                    @if(!empty($mobilenet['inference_time']))
                        {{ $mobilenet['inference_time'] }} ms
                    @else
                        -
                    @endif
                </td>
                <td>
                    @if(!empty($resnet['inference_time']))
                        {{ $resnet['inference_time'] }} ms
                    @else
                        -
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</div>

<p class="small text-muted mb-0">
    * MobileNetV3 umumnya lebih ringan dan cepat sehingga cocok untuk perangkat terbatas (misal mobile).
      ResNet50 biasanya lebih berat, namun secara teori punya kapasitas lebih besar untuk menangkap pola yang kompleks.
</p>

                    <div class="mt-3">
                        <a href="{{ route('trash.form') }}" class="btn btn-outline-secondary w-100 w-md-auto">
                            <i class="fa fa-arrow-left me-1"></i> Klasifikasikan Gambar Lain
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>