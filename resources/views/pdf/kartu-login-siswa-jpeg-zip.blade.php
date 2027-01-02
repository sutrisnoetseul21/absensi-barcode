<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isSingle ? 'Download Kartu JPEG' : 'Download Kartu JPEG (.zip)' }} - {{ $isSingle ? $cards->first()['name'] : $label }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1e3a8a;
            --secondary: #3b82f6;
            --accent: #f59e0b;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px;
            background: #0f172a;
            color: #f8fafc;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .panel {
            max-width: 760px;
            margin: 0 auto 28px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        }

        .panel h1 {
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 800;
        }

        .panel p {
            margin: 0;
            color: #cbd5e1;
            font-size: 13px;
            line-height: 1.5;
        }

        .progress-wrap {
            margin-top: 18px;
            background: #0f172a;
            border-radius: 999px;
            height: 14px;
            overflow: hidden;
            border: 1px solid #334155;
        }

        .progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #10b981, #3b82f6);
            transition: width 0.2s ease;
        }

        .status-row {
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: #e2e8f0;
            font-weight: 600;
        }

        .actions {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            border: 0;
            border-radius: 12px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.15s ease, transform 0.15s ease;
            text-decoration: none;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-primary {
            background: #10b981;
            color: #ffffff;
        }

        .btn-secondary {
            background: #334155;
            color: #f8fafc;
        }

        .btn:hover:not(:disabled) {
            transform: translateY(-1px);
            opacity: 0.95;
        }

        .error-box {
            display: none;
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #fecaca;
            font-size: 12px;
            line-height: 1.5;
        }

        .preview-grid {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
        }

        /* ===== FRONT CARD ONLY (CR80 54:86 -> 306x488 px @2x = 612x976 JPEG) ===== */
        .card {
            width: 306px;
            height: 488px;
            background: #ffffff;
            border-radius: 14px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            flex-shrink: 0;
        }

        .card-bg {
            position: absolute;
            inset: 0;
            z-index: 0;
            background: linear-gradient(160deg, #eff6ff 0%, #ffffff 60%, #fffbeb 100%);
            overflow: hidden;
        }

        .bg-top-strip {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--primary), var(--secondary), var(--accent));
        }

        .bg-bottom-strip {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--accent), var(--secondary), var(--primary));
        }

        .bg-arc {
            position: absolute;
            top: -85px; right: -85px;
            width: 195px; height: 195px;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.08);
        }

        .bg-arc-2 {
            position: absolute;
            bottom: -75px; left: -75px;
            width: 165px; height: 165px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.08);
        }

        .card-content {
            position: relative;
            z-index: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            padding: 18px 18px 12px;
        }

        .header {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
            margin-bottom: 8px;
        }

        .school-name {
            font-size: 12px;
            font-weight: 800;
            line-height: 1.25;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-title {
            font-size: 9px;
            color: #d97706;
            font-weight: 800;
            letter-spacing: 1.4px;
            margin-top: 5px;
            background: rgba(254, 243, 199, 0.85);
            padding: 3px 12px;
            border-radius: 999px;
        }

        .photo-area {
            display: flex;
            justify-content: center;
            margin-top: 14px;
        }

        .photo-frame {
            width: 96px;
            height: 124px;
            border-radius: 10px;
            background: #e2e8f0;
            border: 3px solid #ffffff;
            box-shadow: 0 6px 16px rgba(30, 58, 138, 0.18), 0 0 0 1px rgba(59, 130, 246, 0.2);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-placeholder {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
        }

        .name-section {
            text-align: center;
            margin-top: 12px;
            padding: 0 6px;
        }

        .student-name {
            font-size: 14px;
            font-weight: 800;
            line-height: 1.25;
            color: var(--primary);
            word-break: break-word;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .student-class {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-top: 2px;
        }

        .login-box {
            margin: 10px 4px 0;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 9px 10px;
            text-align: center;
        }

        .login-label {
            font-size: 9.5px;
            color: var(--secondary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .login-value {
            font-size: 20px;
            color: var(--primary);
            font-weight: 900;
            letter-spacing: 2px;
            margin-top: 3px;
        }

        .barcode-section {
            margin-top: 14px;
            text-align: center;
            background: #ffffff;
            border-radius: 8px;
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
        }

        .barcode-section img {
            width: 100%;
            height: 46px;
            object-fit: fill;
            display: block;
        }

        .footer {
            margin-top: auto;
            padding-top: 8px;
            text-align: center;
            font-size: 9px;
            font-weight: 700;
            color: var(--secondary);
        }
    </style>
</head>
<body>
    <div class="panel">
        <h1>{{ $isSingle ? 'Export Kartu Siswa JPEG' : 'Export Kartu Siswa JPEG (.zip)' }}</h1>
        <p>
            Bagian <strong>depan saja</strong> &bull;
            @if($isSingle)
                1 kartu &bull; File: <strong>{{ $targetFilename }}</strong>
            @else
                Total <strong>{{ $cards->count() }}</strong> kartu &bull; File tujuan: <strong>{{ $targetFilename }}</strong>
            @endif
            &bull; Resolusi standar (<code>612&times;976 px</code>, JPEG 90%).
        </p>

        <div class="progress-wrap">
            <div id="progressBar" class="progress-bar"></div>
        </div>
        <div class="status-row">
            <span id="statusText">Menyiapkan library export...</span>
            <span id="countText">0 / {{ $cards->count() }}</span>
        </div>

        <div class="actions">
            <button id="btnDownload" type="button" class="btn btn-primary" disabled>
                {{ $isSingle ? 'Download Ulang JPEG' : 'Download Ulang ZIP' }}
            </button>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup Tab</button>
        </div>

        <div id="errorBox" class="error-box"></div>
    </div>

    <div class="preview-grid" id="cardsContainer">
        @foreach($cards as $card)
            <div class="card" data-filename="{{ $card['filename'] }}">
                <div class="card-bg">
                    <div class="bg-top-strip"></div>
                    <div class="bg-bottom-strip"></div>
                    <div class="bg-arc"></div>
                    <div class="bg-arc-2"></div>
                </div>

                <div class="card-content">
                    <div class="header">
                        @if($logoDataUri)
                            <img class="logo" src="{{ $logoDataUri }}" alt="Logo">
                        @endif
                        <div class="school-name">{{ strtoupper($settings->school_name ?? 'NAMA SEKOLAH') }}</div>
                        <div class="card-title">KARTU SISWA</div>
                    </div>

                    <div class="photo-area">
                        <div class="photo-frame">
                            @if($card['photo_data_uri'])
                                <img src="{{ $card['photo_data_uri'] }}" alt="Foto">
                            @else
                                <div class="photo-placeholder">FOTO</div>
                            @endif
                        </div>
                    </div>

                    <div class="name-section">
                        <div class="student-name">{{ $card['name'] }}</div>
                        <div class="student-class">Kelas {{ $card['class_name'] }}</div>
                    </div>

                    <div class="login-box">
                        <div class="login-label">Username ({{ $card['identifier_label'] }})</div>
                        <div class="login-value">{{ $card['identifier_value'] }}</div>
                    </div>

                    <div class="barcode-section">
                        <img src="{{ $card['barcode_data_uri'] }}" alt="Barcode">
                    </div>

                    <div class="footer">{{ $host }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js" crossorigin="anonymous"></script>
    @unless($isSingle)
        <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js" crossorigin="anonymous"></script>
    @endunless
    <script>
        (function () {
            const isSingle = @json($isSingle);
            const targetFilename = @json($targetFilename);
            const progressBar = document.getElementById('progressBar');
            const statusText = document.getElementById('statusText');
            const countText = document.getElementById('countText');
            const btnDownload = document.getElementById('btnDownload');
            const errorBox = document.getElementById('errorBox');
            const cardEls = Array.from(document.querySelectorAll('#cardsContainer .card'));

            let cachedBlob = null;

            function showError(msg) {
                errorBox.style.display = 'block';
                errorBox.textContent = msg;
                statusText.textContent = 'Gagal memproses export JPEG.';
            }

            function triggerDownload(blob) {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = targetFilename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 10000);
            }

            btnDownload.addEventListener('click', function () {
                if (cachedBlob) {
                    triggerDownload(cachedBlob);
                }
            });

            function canvasToJpegBlob(canvas, quality) {
                return new Promise((resolve, reject) => {
                    canvas.toBlob((blob) => {
                        if (!blob) return reject(new Error('Gagal mengonversi canvas ke JPEG.'));
                        resolve(blob);
                    }, 'image/jpeg', quality);
                });
            }

            async function generateExport() {
                if (typeof html2canvas === 'undefined' || (!isSingle && typeof JSZip === 'undefined')) {
                    showError('Library export gagal dimuat dari CDN. Pastikan koneksi internet aktif lalu muat ulang halaman ini.');
                    return;
                }

                if (cardEls.length === 0) {
                    showError('Tidak ada kartu siswa untuk diproses.');
                    return;
                }

                if (document.fonts && document.fonts.ready) {
                    try { await document.fonts.ready; } catch (_) {}
                }

                if (isSingle) {
                    const el = cardEls[0];
                    statusText.textContent = 'Merender kartu: ' + targetFilename;
                    countText.textContent = '1 / 1';
                    progressBar.style.width = '70%';

                    const canvas = await html2canvas(el, {
                        scale: 2,
                        backgroundColor: '#ffffff',
                        useCORS: true,
                        logging: false,
                    });

                    cachedBlob = await canvasToJpegBlob(canvas, 0.90);
                    progressBar.style.width = '100%';
                    statusText.textContent = 'Selesai! Download JPEG dimulai otomatis.';
                    btnDownload.disabled = false;
                    triggerDownload(cachedBlob);
                    return;
                }

                const zip = new JSZip();
                const usedNames = {};

                for (let i = 0; i < cardEls.length; i++) {
                    const el = cardEls[i];
                    let filename = el.getAttribute('data-filename') || ((i + 1) + ' siswa.jpeg');
                    if (usedNames[filename]) {
                        const base = filename.replace(/\.jpe?g$/i, '');
                        filename = base + ' (' + (usedNames[filename] + 1) + ').jpeg';
                    }
                    usedNames[el.getAttribute('data-filename') || filename] = (usedNames[el.getAttribute('data-filename') || filename] || 0) + 1;

                    statusText.textContent = 'Merender kartu: ' + filename;
                    countText.textContent = (i + 1) + ' / ' + cardEls.length;
                    progressBar.style.width = Math.round(((i + 1) / (cardEls.length + 1)) * 100) + '%';

                    const canvas = await html2canvas(el, {
                        scale: 2,
                        backgroundColor: '#ffffff',
                        useCORS: true,
                        logging: false,
                    });

                    const jpegBlob = await canvasToJpegBlob(canvas, 0.90);
                    zip.file(filename, jpegBlob);
                }

                statusText.textContent = 'Mengompres ke file ZIP...';
                cachedBlob = await zip.generateAsync({ type: 'blob' });
                progressBar.style.width = '100%';
                statusText.textContent = 'Selesai! Download ZIP dimulai otomatis.';
                btnDownload.disabled = false;
                triggerDownload(cachedBlob);
            }

            window.addEventListener('load', function () {
                setTimeout(() => {
                    generateExport().catch((err) => {
                        console.error(err);
                        showError('Terjadi kesalahan saat membuat export: ' + (err?.message || err));
                    });
                }, 300);
            });
        })();
    </script>
</body>
</html>
