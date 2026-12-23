<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Support\AutoMigrate;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $date = $this->parseDate($request->query('date'));
        $schedules = AutoMigrate::run(fn () => Schedule::select(['id', 'schedule_date', 'label', 'created_at', 'updated_at'])
            ->whereDate('schedule_date', $date->toDateString())
            ->latest()
            ->get());

        $signature = $this->makeSignature($schedules);

        return view('driver.index', [
            'date' => $date,
            'prevDate' => $date->copy()->subDay()->toDateString(),
            'nextDate' => $date->copy()->addDay()->toDateString(),
            'isToday' => $date->isToday(),
            'schedules' => $schedules,
            'signature' => $signature,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $date = $this->parseDate($request->query('date'));
        $schedules = AutoMigrate::run(fn () => Schedule::select(['id', 'schedule_date', 'label', 'created_at', 'updated_at'])
            ->whereDate('schedule_date', $date->toDateString())
            ->latest()
            ->get());

        return response()->json([
            'date' => $date->toDateString(),
            'signature' => $this->makeSignature($schedules),
            'count' => $schedules->count(),
            'items' => $schedules->map(fn (Schedule $item) => [
                'id' => $item->id,
                'url' => route('schedules.image', $item) . '?v=' . $item->updated_at->timestamp,
                'label' => $item->label,
                'time' => $item->created_at->format('H:i'),
            ])->values(),
        ]);
    }

    public function image(Schedule $schedule): Response|StreamedResponse
    {
        if ($schedule->image_data) {
            $binary = base64_decode($schedule->image_data, true);
            abort_if($binary === false, 404);

            return response($binary, 200, [
                'Content-Type' => $schedule->image_mime ?: 'image/jpeg',
                'Content-Length' => (string) strlen($binary),
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort_unless($schedule->image_path && Storage::disk('public')->exists($schedule->image_path), 404);

        return Storage::disk('public')->response($schedule->image_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function parseDate(?string $input): Carbon
    {
        if ($input && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $input)->startOfDay();
            } catch (\Throwable) {
                // Fallback to today
            }
        }

        return now()->startOfDay();
    }

    private function makeSignature($schedules): string
    {
        return md5(
            $schedules
                ->map(fn (Schedule $s) => $s->id . ':' . $s->updated_at->timestamp)
                ->implode('|')
        );
    }
}
