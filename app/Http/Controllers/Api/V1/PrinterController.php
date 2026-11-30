<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PrinterResource;
use App\Models\Printer;
use App\Services\UsageCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PrinterController extends Controller
{
    /** GET /api/v1/printers - printer milik site pemegang token */
    public function index(Request $request): AnonymousResourceCollection
    {
        $printers = $request->user()->printers()->with(['site', 'latestReading'])->orderBy('model')->get();

        return PrinterResource::collection($printers);
    }

    /** GET /api/v1/printers/{printer} */
    public function show(Request $request, Printer $printer): PrinterResource
    {
        $this->authorizeSite($request, $printer);

        return new PrinterResource($printer->load(['site', 'latestReading']));
    }

    /** GET /api/v1/printers/{printer}/usage?period=day|week|month&from=Y-m-d&to=Y-m-d */
    public function usage(Request $request, Printer $printer, UsageCalculator $calculator): JsonResponse
    {
        $this->authorizeSite($request, $printer);

        $data = $request->validate([
            'period' => ['nullable', 'in:day,week,month'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $period = $data['period'] ?? 'day';
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now();
        $defaultRangeDays = match ($period) {
            'week' => 84,
            'month' => 365,
            default => 30,
        };
        $from = isset($data['from'])
            ? Carbon::parse($data['from'])->startOfDay()
            : $to->copy()->subDays($defaultRangeDays);

        $rows = collect($calculator->calculate($printer, $from, $to, $period))
            ->map(fn ($r) => ['last_read_at' => $r['last_read_at']->toIso8601String()] + $r)
            ->all();

        return response()->json([
            'printer_id' => $printer->id,
            'period' => $period,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'data' => $rows,
        ]);
    }

    private function authorizeSite(Request $request, Printer $printer): void
    {
        abort_unless($printer->site_id === $request->user()->id, 404);
    }
}
