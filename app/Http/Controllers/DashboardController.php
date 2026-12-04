<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\SoftDeleteStatus;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $yesterday = today()->subDay();
        $revenueStatuses = OrderStatus::revenueStatuses();

        // 1. Sales & Revenue
        $todaySales = round((float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->whereDate('place_at', $today)
            ->sum('total'), 2);

        $yesterdaySales = round((float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->whereDate('place_at', $yesterday)
            ->sum('total'), 2);

        $todaysSalesDelta = $this->calculatePercentDelta($todaySales, $yesterdaySales);

        $totalRevenue = round((float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->sum('total'), 2);

        $thisMonthRevenue = round((float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->whereBetween('place_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total'), 2);

        $lastMonthRevenue = round((float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->whereBetween('place_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
            ->sum('total'), 2);

        $totalRevenueDelta = $this->calculatePercentDelta($thisMonthRevenue, $lastMonthRevenue);

        // 2. Estimated Profit (Gross Revenue - Cost of Goods Sold)
        $grossMargin = (float) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereIn('status', $revenueStatuses))
            ->selectRaw('COALESCE(SUM(line_total - (quantity * unit_cost)), 0) as gross')
            ->value('gross');

        $totalDiscounts = (float) Order::query()
            ->whereIn('status', $revenueStatuses)
            ->sum('discount_amount');

        $estimatedProfit = max(round($grossMargin - $totalDiscounts, 2), 0.0);
        $estimatedProfitDelta = $totalRevenueDelta;

        // 3. Expenses
        $totalExpenses = round((float) Expense::query()->sum('amount'), 2);
        $totalExpensesDelta = 0.0;

        // 4. Products & Categories
        $totalProducts = Product::query()->count();
        $activeCategories = Category::query()
            ->where('status', SoftDeleteStatus::Active->value)
            ->count();

        // 5. Low Stock Products
        $lowStockProducts = Product::query()
            ->with(['category', 'unit'])
            ->where(function ($query): void {
                $query->lowStock()->orWhere(fn ($q) => $q->outOfStock());
            })
            ->get();

        // 6. Recent Orders
        $recentOrders = Order::query()
            ->with(['customer', 'cashier', 'payments.paymentMethod'])
            ->latest('id')
            ->take(5)
            ->get();

        // 7. Best Sellers (Aggregated by real units sold)
        $bestSellerItems = OrderItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->whereHas('order', fn ($q) => $q->whereIn('status', $revenueStatuses))
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->with(['product.category', 'product.unit'])
            ->get();

        $bestSellers = $bestSellerItems->map(fn ($item) => [
            'id' => $item->product?->id,
            'name' => $item->product?->name ?? 'Unknown product',
            'category' => $item->product?->category?->name ?? 'Uncategorized',
            'image' => $item->product?->image,
            'sold' => (float) $item->total_sold,
        ]);

        if ($bestSellers->count() < 5) {
            $existingIds = $bestSellers->pluck('id')->filter()->all();
            $fillers = Product::query()
                ->with('category')
                ->whereNotIn('id', $existingIds)
                ->limit(5 - $bestSellers->count())
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'category' => $p->category?->name ?? 'Uncategorized',
                    'image' => $p->image,
                    'sold' => 0.0,
                ]);

            $bestSellers = $bestSellers->concat($fillers);
        }

        // 8. Chart Series
        $charts = [
            'today' => $this->buildTodayChartSeries(),
            'week' => $this->buildWeekChartSeries(),
            'month' => $this->buildMonthChartSeries(),
        ];

        return view('dashboard.index', [
            'stats' => [
                'todays_sales' => $todaySales,
                'todays_sales_delta' => $todaysSalesDelta,
                'total_revenue' => $totalRevenue,
                'total_revenue_delta' => $totalRevenueDelta,
                'estimated_profit' => $estimatedProfit,
                'estimated_profit_delta' => $estimatedProfitDelta,
                'total_expenses' => $totalExpenses,
                'total_expenses_delta' => $totalExpensesDelta,
            ],
            'charts' => $charts,
            'totalProducts' => $totalProducts,
            'activeCategories' => $activeCategories,
            'lowStockProducts' => $lowStockProducts,
            'recentOrders' => $recentOrders,
            'bestSellers' => $bestSellers,
        ]);
    }

    private function calculatePercentDelta(float $current, float $previous): float
    {
        if ($previous > 0) {
            return round((($current - $previous) / $previous) * 100, 1);
        }

        return $current > 0 ? 100.0 : 0.0;
    }

    /**
     * @return array<int, array{label: string, value: float, previous: float}>
     */
    private function buildTodayChartSeries(): array
    {
        $labels = ['8a', '10a', '12p', '2p', '4p', '6p', '8p'];
        $bucketResolver = fn (Carbon $placedAt): int => $this->hourToBin((int) $placedAt->format('H'));

        $todayValues = $this->sumRevenueByBuckets(
            today()->startOfDay(),
            today()->endOfDay(),
            count($labels),
            $bucketResolver
        );
        $yesterdayValues = $this->sumRevenueByBuckets(
            today()->subDay()->startOfDay(),
            today()->subDay()->endOfDay(),
            count($labels),
            $bucketResolver
        );

        return $this->formatChartSeries($labels, $todayValues, $yesterdayValues);
    }

    /**
     * @return array<int, array{label: string, value: float, previous: float}>
     */
    private function buildWeekChartSeries(): array
    {
        $labels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $bucketResolver = fn (Carbon $placedAt): int => (int) $placedAt->dayOfWeekIso - 1;

        $currentValues = $this->sumRevenueByBuckets(
            now()->startOfWeek(),
            now()->endOfWeek(),
            count($labels),
            $bucketResolver
        );
        $previousValues = $this->sumRevenueByBuckets(
            now()->subWeek()->startOfWeek(),
            now()->subWeek()->endOfWeek(),
            count($labels),
            $bucketResolver
        );

        return $this->formatChartSeries($labels, $currentValues, $previousValues);
    }

    /**
     * @return array<int, array{label: string, value: float, previous: float}>
     */
    private function buildMonthChartSeries(): array
    {
        $labels = ['Wk 1', 'Wk 2', 'Wk 3', 'Wk 4'];
        $bucketResolver = function (Carbon $placedAt): int {
            $day = (int) $placedAt->format('d');

            return match (true) {
                $day <= 7 => 0,
                $day <= 14 => 1,
                $day <= 21 => 2,
                default => 3,
            };
        };

        $currentValues = $this->sumRevenueByBuckets(
            now()->startOfMonth(),
            now()->endOfMonth(),
            count($labels),
            $bucketResolver
        );
        $previousValues = $this->sumRevenueByBuckets(
            now()->subMonth()->startOfMonth(),
            now()->subMonth()->endOfMonth(),
            count($labels),
            $bucketResolver
        );

        return $this->formatChartSeries($labels, $currentValues, $previousValues);
    }

    /**
     * @param  callable(Carbon): int  $bucketResolver
     * @return array<int, float>
     */
    private function sumRevenueByBuckets(
        Carbon $start,
        Carbon $end,
        int $bucketCount,
        callable $bucketResolver
    ): array {
        $values = array_fill(0, $bucketCount, 0.0);

        $orders = Order::query()
            ->whereIn('status', OrderStatus::revenueStatuses())
            ->whereBetween('place_at', [$start, $end])
            ->get(['total', 'place_at']);

        foreach ($orders as $order) {
            $bucket = $bucketResolver(Carbon::parse($order->place_at));
            if ($bucket >= 0 && $bucket < $bucketCount) {
                $values[$bucket] += (float) $order->total;
            }
        }

        return $values;
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, float>  $current
     * @param  array<int, float>  $previous
     * @return array<int, array{label: string, value: float, previous: float}>
     */
    private function formatChartSeries(array $labels, array $current, array $previous): array
    {
        return collect($labels)->map(fn (string $label, int $index): array => [
            'label' => $label,
            'value' => round($current[$index], 2),
            'previous' => round($previous[$index], 2),
        ])->all();
    }

    private function hourToBin(int $hour): int
    {
        return match (true) {
            $hour < 9 => 0,
            $hour < 11 => 1,
            $hour < 13 => 2,
            $hour < 15 => 3,
            $hour < 17 => 4,
            $hour < 19 => 5,
            default => 6,
        };
    }
}
