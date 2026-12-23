@extends('layouts.app')

@section('title', 'Jadwal · ' . $date->translatedFormat('d M Y'))

@section('content')
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand">
            <span>Jadwal</span>
            <span class="live-dot" title="Live"></span>
        </a>
        <div class="topbar-actions">
            <button type="button" id="refreshBtn" class="icon-btn" aria-label="Perbarui" title="Perbarui">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                    <path d="M21 3v6h-6"/>
                </svg>
            </button>
            <a href="{{ route('admin.index') }}" class="icon-btn" aria-label="Admin" title="Admin">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
            </a>
        </div>
    </div>
</header>

<main class="container">
    <div class="datebar">
        <div class="date-nav">
            <a href="{{ route('home', ['date' => $prevDate]) }}" class="icon-btn" aria-label="Hari sebelumnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
            </a>

            <label class="date-trigger">
                <span>
                    @if($isToday)
                        Hari Ini · {{ $date->translatedFormat('d M') }}
                    @else
                        {{ $date->translatedFormat('D, d M Y') }}
                    @endif
                </span>
                <input type="date" id="datePicker" value="{{ $date->toDateString() }}">
            </label>

            <a href="{{ route('home', ['date' => $nextDate]) }}" class="icon-btn" aria-label="Hari berikutnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </a>
        </div>

        @unless($isToday)
            <a href="{{ route('home') }}" class="pill-btn">Hari Ini</a>
        @endunless
    </div>

    <div id="scheduleFeed" class="schedule-list">
        @php
            $latest = $schedules->first();
            $history = $schedules->slice(1);
        @endphp

        @if($latest)
            <article class="schedule-card">
                <button
                    type="button"
                    class="schedule-img-wrap"
                    data-lightbox-src="{{ route('schedules.image', $latest) }}?v={{ $latest->updated_at->timestamp }}"
                    data-lightbox-title="{{ $latest->label ?: $date->translatedFormat('d M Y') }}"
                >
                    <img
                        src="{{ route('schedules.image', $latest) }}?v={{ $latest->updated_at->timestamp }}"
                        alt="Jadwal {{ $date->toDateString() }}"
                        class="schedule-img"
                        loading="eager"
                    >
                </button>
                <div class="schedule-meta">
                    <span class="schedule-label">{{ $latest->label ?: 'Jadwal Terbaru' }}</span>
                    <span class="schedule-time">{{ $latest->created_at->format('H:i') }}</span>
                </div>
            </article>

            @if($history->isNotEmpty())
                <details class="history-box">
                    <summary class="history-summary">
                        <span>Riwayat ({{ $history->count() }})</span>
                        <svg class="history-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>
                    <div class="history-list">
                        @foreach($history as $item)
                            <button
                                type="button"
                                class="history-row"
                                data-lightbox-src="{{ route('schedules.image', $item) }}?v={{ $item->updated_at->timestamp }}"
                                data-lightbox-title="{{ $item->label ?: 'Riwayat · ' . $item->created_at->format('H:i') }}"
                            >
                                <img
                                    src="{{ route('schedules.image', $item) }}?v={{ $item->updated_at->timestamp }}"
                                    alt="Riwayat"
                                    class="history-thumb"
                                    loading="lazy"
                                >
                                <div class="history-info">
                                    <div class="history-title">{{ $item->label ?: 'Jadwal' }}</div>
                                    <div class="history-time">{{ $item->created_at->format('H:i') }}</div>
                                </div>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--text-muted);flex-shrink:0;">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </button>
                        @endforeach
                    </div>
                </details>
            @endif
        @else
            <div class="empty-state">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                <p>Belum ada jadwal</p>
            </div>
        @endif
    </div>
</main>

<div id="lightbox" class="lightbox" role="dialog" aria-modal="true">
    <div class="lightbox-bar">
        <span id="lightboxTitle" style="font-size:14px;font-weight:500;">Jadwal</span>
        <div class="lightbox-actions">
            <button type="button" id="zoomToggle" class="lightbox-btn">Zoom</button>
            <a id="downloadLink" href="#" download class="lightbox-btn">Unduh</a>
            <button type="button" id="closeLightbox" class="lightbox-btn">Tutup</button>
        </div>
    </div>
    <div id="lightboxStage" class="lightbox-stage">
        <img id="lightboxImg" src="" alt="Jadwal">
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const currentDate = @json($date->toDateString());
    const feedUrl = @json(route('schedules.feed'));
    let currentSignature = @json($signature);

    const feedEl = document.getElementById('scheduleFeed');
    const refreshBtn = document.getElementById('refreshBtn');
    const datePicker = document.getElementById('datePicker');

    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxTitle = document.getElementById('lightboxTitle');
    const lightboxStage = document.getElementById('lightboxStage');
    const zoomToggle = document.getElementById('zoomToggle');
    const downloadLink = document.getElementById('downloadLink');
    const closeLightbox = document.getElementById('closeLightbox');

    datePicker.addEventListener('change', (e) => {
        if (e.target.value) {
            window.location.href = `/?date=${encodeURIComponent(e.target.value)}`;
        }
    });

    function openLightbox(src, title) {
        lightboxImg.src = src;
        lightboxTitle.textContent = title || 'Jadwal';
        downloadLink.href = src;
        lightboxStage.classList.remove('zoomed');
        zoomToggle.textContent = 'Zoom';
        lightbox.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function hideLightbox() {
        lightbox.classList.remove('open');
        document.body.style.overflow = '';
    }

    feedEl.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-lightbox-src]');
        if (!trigger) return;
        openLightbox(trigger.dataset.lightboxSrc, trigger.dataset.lightboxTitle);
    });

    zoomToggle.addEventListener('click', () => {
        const zoomed = lightboxStage.classList.toggle('zoomed');
        zoomToggle.textContent = zoomed ? 'Fit' : 'Zoom';
    });

    lightboxImg.addEventListener('click', () => {
        const zoomed = lightboxStage.classList.toggle('zoomed');
        zoomToggle.textContent = zoomed ? 'Fit' : 'Zoom';
    });

    closeLightbox.addEventListener('click', hideLightbox);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideLightbox();
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function renderItems(items) {
        if (!items.length) {
            feedEl.innerHTML = `
                <div class="empty-state">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                    <p>Belum ada jadwal</p>
                </div>`;
            return;
        }

        const [latest, ...history] = items;
        const latestLabel = escapeHtml(latest.label || 'Jadwal Terbaru');
        const latestTime = escapeHtml(latest.time || '');
        const latestUrl = escapeHtml(latest.url);

        let html = `
            <article class="schedule-card">
                <button type="button" class="schedule-img-wrap" data-lightbox-src="${latestUrl}" data-lightbox-title="${latestLabel}">
                    <img src="${latestUrl}" alt="Jadwal" class="schedule-img">
                </button>
                <div class="schedule-meta">
                    <span class="schedule-label">${latestLabel}</span>
                    <span class="schedule-time">${latestTime}</span>
                </div>
            </article>`;

        if (history.length) {
            const rows = history.map((item) => {
                const label = escapeHtml(item.label || 'Jadwal');
                const time = escapeHtml(item.time || '');
                const url = escapeHtml(item.url);
                return `
                    <button type="button" class="history-row" data-lightbox-src="${url}" data-lightbox-title="${label}">
                        <img src="${url}" alt="Riwayat" class="history-thumb" loading="lazy">
                        <div class="history-info">
                            <div class="history-title">${label}</div>
                            <div class="history-time">${time}</div>
                        </div>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--text-muted);flex-shrink:0;">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </button>`;
            }).join('');

            html += `
                <details class="history-box">
                    <summary class="history-summary">
                        <span>Riwayat (${history.length})</span>
                        <svg class="history-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>
                    <div class="history-list">${rows}</div>
                </details>`;
        }

        feedEl.innerHTML = html;
    }

    async function checkUpdates(manual = false) {
        if (manual) refreshBtn.classList.add('spinning');
        try {
            const res = await fetch(`${feedUrl}?date=${encodeURIComponent(currentDate)}`, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.signature !== currentSignature) {
                currentSignature = data.signature;
                renderItems(data.items || []);
            }
        } catch (_) {
            // Silent retry on next poll
        } finally {
            if (manual) {
                setTimeout(() => refreshBtn.classList.remove('spinning'), 350);
            }
        }
    }

    refreshBtn.addEventListener('click', () => checkUpdates(true));

    setInterval(() => {
        if (document.visibilityState === 'visible') {
            checkUpdates(false);
        }
    }, 15000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            checkUpdates(false);
        }
    });
})();
</script>
@endpush
