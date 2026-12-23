<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Services\ImageCompressor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ScheduleAdminController extends Controller
{
    public function index(): View
    {
        $schedules = Schedule::select(['id', 'schedule_date', 'label', 'image_size', 'created_at', 'updated_at'])
            ->orderByDesc('schedule_date')
            ->latest()
            ->paginate(20);

        return view('admin.index', [
            'schedules' => $schedules,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(Request $request, ImageCompressor $compressor): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_date' => ['required', 'date'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'label' => ['nullable', 'string', 'max:120'],
            'replace_existing' => ['nullable', 'boolean'],
        ], [
            'image.required' => 'Pilih gambar jadwal dulu.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 10 MB.',
        ]);

        if ($request->boolean('replace_existing')) {
            $existing = Schedule::whereDate('schedule_date', $validated['schedule_date'])->get();
            foreach ($existing as $item) {
                if ($item->image_path && Storage::disk('public')->exists($item->image_path)) {
                    Storage::disk('public')->delete($item->image_path);
                }
                $item->delete();
            }
        }

        $compressed = $compressor->compress($request->file('image'));

        Schedule::create([
            'schedule_date' => $validated['schedule_date'],
            'image_data' => $compressed['base64'],
            'image_mime' => $compressed['mime'],
            'image_size' => $compressed['size'],
            'label' => $validated['label'] ?? null,
            'uploaded_by' => $request->user()?->id,
        ]);

        $kb = max(1, (int) round($compressed['size'] / 1024));

        return redirect()
            ->route('admin.index')
            ->with('success', "Jadwal berhasil diupload ({$kb} KB).");
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        if ($schedule->image_path && Storage::disk('public')->exists($schedule->image_path)) {
            Storage::disk('public')->delete($schedule->image_path);
        }

        $schedule->delete();

        return redirect()
            ->route('admin.index')
            ->with('success', 'Jadwal dihapus.');
    }
}
