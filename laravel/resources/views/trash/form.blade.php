<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Klasifikasi Sampah</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- FontAwesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #e0f7fa, #e8f5e9);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 0;
        }

        .upload-card {
            max-width: 480px;
            width: 100%;
        }

        .upload-area {
            border: 2px dashed #9e9e9e;
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
            transition: border-color 0.2s ease, background-color 0.2s ease;
            background-color: #fafafa;
        }

        .upload-area.dragover {
            border-color: #2196f3;
            background-color: #e3f2fd;
        }

        .preview-image {
            max-height: 260px;
            object-fit: contain;
        }

        @media (max-width: 576px) {
            .upload-card {
                margin: 0 1rem;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="upload-card card shadow-lg mx-auto border-0 rounded-4">
        <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
                <div class="rounded-circle bg-success-subtle d-inline-flex align-items-center justify-content-center mb-2" style="width:70px; height:70px;">
                    <i class="fa fa-recycle text-success fs-3"></i>
                </div>
                <h2 class="h4 mb-1">Klasifikasi Sampah</h2>
                <p class="text-muted small mb-0">
                    Unggah foto sampah untuk mengetahui apakah termasuk <strong>organik</strong> atau <strong>anorganik</strong>.
                </p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('trash.predict') }}" enctype="multipart/form-data" id="uploadForm">
                @csrf

                {{-- Area upload utama --}}
                <div id="uploadArea" class="upload-area mb-3">
                    <i class="fa fa-cloud-upload-alt text-primary fs-1 mb-2"></i>
                    <p class="fw-semibold mb-1">Tarik & lepas gambar ke sini</p>
                    <p class="text-muted small mb-2">atau</p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center mb-2">
                        <button type="button" id="btnGallery" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-folder-open me-1"></i> Galeri
                        </button>
                        <button type="button" id="btnCamera" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-camera me-1"></i> Kamera
                        </button>
                    </div>
                    <input
                        class="form-control d-none"
                        type="file"
                        id="image"
                        name="image"
                        accept="image/*,image/heic,image/heif,image/webp"
                        required
                    >
                    <p class="text-muted small mb-0">
                        Format yang didukung: JPG, PNG &middot; Maksimal 4MB
                    </p>
                </div>

                {{-- Preview gambar --}}
                <div id="previewContainer" class="mb-3 d-none">
                    <p class="small text-muted mb-1">Pratinjau gambar:</p>
                    <div class="border rounded-3 p-2 text-center bg-white">
                        <img id="previewImage" src="#" alt="Preview" class="img-fluid preview-image rounded-3">
                    </div>
                </div>

                <button type="submit" class="btn btn-success w-100">
                    <i class="fa fa-magic me-1"></i> Klasifikasikan Sekarang
                </button>
            </form>

            <p class="text-center text-muted small mt-3 mb-0">
                Aplikasi ini menggunakan model <strong>Deep Learning</strong> (MobileNetV3 &amp; ResNet50)
                untuk membantu memilah sampah secara cerdas.
            </p>
        </div>
    </div>
</div>

{{-- Bootstrap JS (opsional, untuk komponen tambahan) --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const fileInput       = document.getElementById('image');
    const uploadArea      = document.getElementById('uploadArea');
    const previewContainer = document.getElementById('previewContainer');
    const previewImage    = document.getElementById('previewImage');
    const btnGallery      = document.getElementById('btnGallery');
    const btnCamera       = document.getElementById('btnCamera');

    // Buka file dialog saat klik area (hindari double-trigger saat klik tombol/label)
    uploadArea.addEventListener('click', (e) => {
        // Jika klik berasal dari tombol/input/link, biarkan (button punya handler sendiri)
        if (e.target.closest('input') || e.target.closest('button') || e.target.closest('a')) {
            return;
        }
        openGalleryPicker();
    });

    btnGallery.addEventListener('click', (e) => {
        e.preventDefault();
        openGalleryPicker();
    });

    btnCamera.addEventListener('click', (e) => {
        e.preventDefault();
        openCameraPicker();
    });

    // Drag & drop style
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('dragover');
        });
    });

    uploadArea.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files && files[0]) {
            fileInput.files = files;
            showPreview(files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            showPreview(file);
        }
    });

    function showPreview(file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImage.src = e.target.result;
            previewContainer.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }

    function openGalleryPicker() {
        // Pastikan browser menawarkan pemilih file/galeri (tanpa memaksa kamera)
        fileInput.removeAttribute('capture');
        fileInput.click();
    }

    function openCameraPicker() {
        // Di mobile, `capture` akan memunculkan opsi kamera (jika didukung)
        fileInput.setAttribute('capture', 'environment');
        fileInput.click();
    }
</script>

</body>
</html>