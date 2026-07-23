<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'string', 'max:100'],
            'event_type' => ['required', 'in:visit,click,document_view,contact'],
            'path' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ]);

        AnalyticsEvent::create([
            ...$data,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'created_at' => now(),
        ]);

        return response()->json(status: 202);
    }

    public function summary(): JsonResponse
    {
        return response()->json([
            'visits' => AnalyticsEvent::where('event_type', 'visit')->count(),
            'unique_visitors' => AnalyticsEvent::where('event_type', 'visit')->distinct('session_id')->count('session_id'),
            'clicks' => AnalyticsEvent::where('event_type', 'click')->count(),
            'document_views' => AnalyticsEvent::where('event_type', 'document_view')->count(),
            'events_by_day' => AnalyticsEvent::query()
                ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get(),
        ]);
    }
}
