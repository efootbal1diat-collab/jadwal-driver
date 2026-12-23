@extends('layouts.app')

@section('title', 'Admin · Upload Jadwal')

@section('content')
<header class="topbar">
    <div class="topbar-inner">
        <span class="brand">Admin</span>
        <div class="topbar-actions">
            <a href="{{ route('home') }}" class="btn btn-ghost">Jadwal</a>
            <a href="{{ route('admin.account') }}" class="btn btn-ghost">Akun</a>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-ghost">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="container">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <section class="card">
        <form method="POST" action="{{ route('admin.schedules.store') }}" enctype="multipart/form-data" class="stack">
            @csrf

            <div class="field">
                <label for="schedule_date">Tanggal</label>
                <input id="schedule_date" name="schedule_date" type="date" value="{{ old('schedule_date', $today) }}" class="input" required>
            </div>

            <div class="field">
                <label>Gambar Jadwal</label>
                <div class="dropzone">
                    <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/webp" required>
                    <div class="dropzone-text" id="fileNameText">Pilih JPG / PNG</div>
                    <div class="dropzone-sub">Maks. 10 MB</div>
                </div>
                <img id="previewImg" class="preview-img" alt="Preview">
            </div>

            <div class="field">
                <label for="label">Catatan (opsional)</label>
                <input id="label" name="label" type="text" value="{{ old('label') }}" placeholder="Misal: Shift Pagi" maxlength="120" class="input">
            </div>

            <label class="check-row">
                <input type="checkbox" name="replace_existing" value="1">
                <span>Ganti jadwal lama di tanggal ini</span>
            </label>

            <button type="submit" class="btn btn-primary">Upload Jadwal</button>
        </form>
    </section>

    @if($schedules->count())
        <section class="admin-list">
            @foreach($schedules as $item)
                <div class="admin-row">
                    <a href="{{ route('schedules.image', $item) }}" target="_blank" rel="noopener">
                        <img src="{{ route('schedules.image', $item) }}?v={{ $item->updated_at->timestamp }}" alt="Jadwal" class="admin-thumb">
                    </a>
                    <div class="admin-info">
                        <div class="admin-date">{{ $item->schedule_date->translatedFormat('d M Y') }}</div>
                        <div class="admin-sub">
                            {{ $item->created_at->format('H:i') }}
                            @if($item->formatted_size)
                                · {{ $item->formatted_size }}
                            @endif
                            @if($item->label)
                                · {{ $item->label }}
                            @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.schedules.destroy', $item) }}" onsubmit="return confirm('Hapus jadwal ini?')" style="margin:0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            @endforeach
        </section>

        @if($schedules->hasPages())
            <div style="margin-top:12px;display:flex;justify-content:space-between;font-size:13px;">
                @if($schedules->onFirstPage())
                    <span></span>
                @else
                    <a href="{{ $schedules->previousPageUrl() }}" class="pill-btn">← Sebelumnya</a>
                @endif

                @if($schedules->hasMorePages())
                    <a href="{{ $schedules->nextPageUrl() }}" class="pill-btn">Berikutnya →</a>
                @endif
            </div>
        @endif
    @endif
</main>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('imageInput');
    const preview = document.getElementById('previewImg');
    const text = document.getElementById('fileNameText');
    const form = input.closest('form');
    const submitBtn = form.querySelector('button[type="submit"]');

    function compressImage(file) {
        return new Promise((resolve) => {
            const img = new Image();
            const url = URL.createObjectURL(file);
            img.onload = () => {
                URL.revokeObjectURL(url);
                const maxW = 1400;
                const maxH = 2000;
                const scale = Math.min(1, maxW / img.width, maxH / img.height);
                const w = Math.max(1, Math.round(img.width * scale));
                const h = Math.max(1, Math.round(img.height * scale));

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);

                const qualities = [0.74, 0.60, 0.48];
                const tryQuality = (idx) => {
                    canvas.toBlob((blob) => {
                        if (!blob) return resolve(file);
                        if (blob.size <= 250000 || idx === qualities.length - 1) {
                            const baseName = file.name.replace(/\.[^.]+$/, '') || 'jadwal';
                            resolve(new File([blob], baseName + '.jpg', { type: 'image/jpeg' }));
                        } else {
                            tryQuality(idx + 1);
                        }
                    }, 'image/jpeg', qualities[idx]);
                };
                tryQuality(0);
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                resolve(file);
            };
            img.src = url;
        });
    }

    input.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        text.textContent = 'Mengompres gambar...';
        submitBtn.disabled = true;

        const compressed = await compressImage(file);
        try {
            const dt = new DataTransfer();
            dt.items.add(compressed);
            input.files = dt.files;
        } catch (_) {}

        const kb = Math.max(1, Math.round(compressed.size / 1024));
        text.textContent = `${compressed.name} (${kb} KB)`;
        submitBtn.disabled = false;

        const reader = new FileReader();
        reader.onload = (ev) => {
            preview.src = ev.target.result;
            preview.classList.add('show');
        };
        reader.readAsDataURL(compressed);
    });
})();
</script>
@endpush
