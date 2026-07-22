<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Policies\ReportPolicy;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function inventoryValuation(Request $request)
    {
        $this->ensureCanViewReports($request);

        return response()->json([
            'data' => $this->reports->inventoryValuation($request->integer('warehouse_id') ?: null),
        ]);
    }

    public function lowStock(Request $request)
    {
        $this->ensureCanViewReports($request);

        return response()->json([
            'data' => $this->reports->lowStock($request->integer('warehouse_id') ?: null),
        ]);
    }

    public function purchaseTrends(Request $request)
    {
        $this->ensureCanViewReports($request);

        return response()->json([
            'data' => $this->reports->purchaseTrends($this->parseDate($request, 'from'), $this->parseDate($request, 'to')),
        ]);
    }

    public function salesSummary(Request $request)
    {
        $this->ensureCanViewReports($request);

        return response()->json([
            'data' => $this->reports->salesSummary($this->parseDate($request, 'from'), $this->parseDate($request, 'to')),
        ]);
    }

    public function warehousePerformance(Request $request)
    {
        $this->ensureCanViewReports($request);

        return response()->json([
            'data' => $this->reports->warehousePerformance($this->parseDate($request, 'from'), $this->parseDate($request, 'to')),
        ]);
    }

    /**
     * ReportPolicy isn't tied to any Eloquent model (reports aren't "a" resource
     * the way a Product or Order is), so it can't be resolved through Laravel's
     * $this->authorize($ability, [Model::class, ...]) class-guessing mechanism
     * the way StockMovementPolicy is. Calling it directly is simpler and correct.
     */
    private function ensureCanViewReports(Request $request): void
    {
        if (! app(ReportPolicy::class)->view($request->user())) {
            throw new AccessDeniedHttpException('This action is unauthorized.');
        }
    }

    private function parseDate(Request $request, string $key): ?Carbon
    {
        $value = $request->query($key);

        return $value ? Carbon::parse($value) : null;
    }
}
