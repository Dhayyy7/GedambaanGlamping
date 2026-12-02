<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Expense;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Resolve period bounds, display label, and overlapping bookings query filter.
     */
    private function resolvePeriodContext(Request $request): array
    {
        $month = (int) $request->input('month', date('m'));
        $year = (int) $request->input('year', date('Y'));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $hasDateFilter = $request->filled('start_date') || $request->filled('end_date');

        if ($hasDateFilter) {
            $periodStart = !empty($startDate) ? Carbon::parse($startDate)->format('Y-m-d') : null;
            $periodEnd = !empty($endDate) ? Carbon::parse($endDate)->format('Y-m-d') : null;

            if ($periodStart && $periodEnd && $periodEnd < $periodStart) {
                [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
            }

            if ($periodStart && $periodEnd) {
                $monthName = Carbon::parse($periodStart)->format('d/m/Y') . ' s/d ' . Carbon::parse($periodEnd)->format('d/m/Y');
                $fileSuffix = $periodStart . '_sd_' . $periodEnd;
            } elseif ($periodStart) {
                $monthName = 'Mulai ' . Carbon::parse($periodStart)->format('d/m/Y');
                $fileSuffix = 'Mulai_' . $periodStart;
            } else {
                $monthName = 'Sampai ' . Carbon::parse($periodEnd)->format('d/m/Y');
                $fileSuffix = 'Sampai_' . $periodEnd;
            }
            $displayYear = '';
        } else {
            $monthStart = Carbon::createFromDate($year, $month, 1);
            $periodStart = $monthStart->copy()->startOfMonth()->format('Y-m-d');
            $periodEnd = $monthStart->copy()->endOfMonth()->format('Y-m-d');
            $monthName = $monthStart->translatedFormat('F');
            $fileSuffix = str_replace(' ', '_', $monthName) . '_' . $year;
            $displayYear = $year;
        }

        return [
            'month' => $month,
            'year' => $year,
            'display_year' => $displayYear,
            'month_name' => $monthName,
            'file_suffix' => $fileSuffix,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'has_date_filter' => $hasDateFilter,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ];
    }

    /**
     * Fetch bookings whose stay nights may overlap [$rangeStart, $rangeEnd].
     */
    private function fetchOverlappingBookings(?string $rangeStart, ?string $rangeEnd, array $statuses = [0, 1, 2, 3, 4])
    {
        $query = Booking::with(['room' => fn($q) => $q->withTrashed()])
            ->whereIn('status', $statuses);

        if ($rangeEnd !== null) {
            $query->whereDate('check_in_date', '<=', $rangeEnd);
        }

        if ($rangeStart !== null) {
            $query->where(function ($q) use ($rangeStart) {
                $q->whereDate('check_out_date', '>', $rangeStart)
                  ->orWhere(function ($sub) use ($rangeStart) {
                      $sub->whereColumn('check_out_date', '<=', 'check_in_date')
                          ->whereDate('check_in_date', '>=', $rangeStart);
                  });
            });
        }

        return $query->orderBy('check_in_date', 'asc')->get();
    }

    /**
     * Count total nights across a collection of Booking records.
     */
    private function countTotalNightsFromBookings($bookings): int
    {
        $total = 0;
        foreach ($bookings as $b) {
            if ($b->check_in_date && $b->check_out_date) {
                $in = Carbon::parse($b->check_in_date)->startOfDay();
                $out = Carbon::parse($b->check_out_date)->startOfDay();
                $total += max(1, $in->diffInDays($out, false) > 0 ? $in->diffInDays($out) : 1);
            } else {
                $total += max(1, (int) ($b->total_nights ?? 1));
            }
        }
        return $total;
    }

    /**
     * Display the admin dashboard analytics.
     */
    public function index(Request $request)
    {
        // 1. Calculate All-Time Real Stat Metrics (per stay night + transaction count)
        $totalRooms = Room::count();

        $allActiveRows = Booking::whereIn('status', [2, 3, 4])
            ->get(['id', 'check_in_date', 'check_out_date', 'total_nights']);
        $activeTransactions = $allActiveRows->count();
        $activeBookings = $this->countTotalNightsFromBookings($allActiveRows);

        $allPendingRows = Booking::where('status', 1)
            ->get(['id', 'check_in_date', 'check_out_date', 'total_nights']);
        $pendingTransactions = $allPendingRows->count();
        $pendingCount = $this->countTotalNightsFromBookings($allPendingRows);

        $ctx = $this->resolvePeriodContext($request);
        $currentMonth = sprintf('%02d', $ctx['month']);
        $currentYear = $ctx['year'];
        $startDate = $ctx['start_date'];
        $endDate = $ctx['end_date'];
        $hasDateFilter = $ctx['has_date_filter'];
        $periodStart = $ctx['period_start'];
        $periodEnd = $ctx['period_end'];

        // Determine Chart Date Range
        if ($hasDateFilter) {
            $chartStart = !empty($periodStart) ? Carbon::parse($periodStart) : Carbon::parse($periodEnd)->startOfMonth();
            $chartEnd = !empty($periodEnd) ? Carbon::parse($periodEnd) : Carbon::parse($periodStart)->endOfMonth();
            if ($chartEnd->lt($chartStart)) {
                [$chartStart, $chartEnd] = [$chartEnd, $chartStart];
            }
            if ($chartStart->diffInDays($chartEnd) > 62) {
                $chartEnd = (clone $chartStart)->addDays(62);
            }
        } else {
            $chartStart = Carbon::createFromDate($currentYear, (int) $currentMonth, 1)->startOfMonth();
            $chartEnd = $chartStart->copy()->endOfMonth();
        }

        // Fetch bookings overlapping the union of KPI period & chart window
        $fetchStart = $periodStart !== null ? min($periodStart, $chartStart->format('Y-m-d')) : null;
        $fetchEnd = $periodEnd !== null ? max($periodEnd, $chartEnd->format('Y-m-d')) : null;
        $overlappingBookings = $this->fetchOverlappingBookings($fetchStart, $fetchEnd, [0, 2, 3, 4]);

        // Expand bookings into per-night entries for KPI period
        $periodNightEntries = Booking::expandNightEntries($overlappingBookings, $periodStart, $periodEnd);
        $activePeriodNights = $periodNightEntries->whereIn('status', [2, 3, 4]);

        $monthlyActiveBookings = $activePeriodNights->count();
        $monthlyActiveTransactions = $activePeriodNights->pluck('booking_id')->unique()->count();

        $monthlyLunasRevenue = $activePeriodNights->whereIn('status', [2, 3])->sum('total_price');
        $monthlyDpTotal = $activePeriodNights->where('status', 4)->sum('total_price');

        // Pendapatan Riil: Lunas/Selesai (100%) + DP 50% (dihitung 50% yang sudah masuk rekening)
        $monthlyRealRevenue = $monthlyLunasRevenue + ($monthlyDpTotal * 0.5);

        // Estimasi Pendapatan: Lunas/Selesai (100%) + DP 50% (dihitung 100% jika lunas nanti)
        $monthlyRevenue = $monthlyLunasRevenue + $monthlyDpTotal;

        // Expenses filtered by period
        $expenseQuery = Expense::query();
        if ($periodStart !== null) {
            $expenseQuery->whereDate('tanggal', '>=', $periodStart);
        }
        if ($periodEnd !== null) {
            $expenseQuery->whereDate('tanggal', '<=', $periodEnd);
        }
        $monthlyExpense = $expenseQuery->sum('harga');

        $netIncome = $monthlyRevenue - $monthlyExpense;

        // 2. Prepare Grouped Bar Chart Data (per stay night on each day)
        $chartNightEntries = Booking::expandNightEntries(
            $overlappingBookings,
            $chartStart->format('Y-m-d'),
            $chartEnd->format('Y-m-d')
        );

        $lunasPerDay = $chartNightEntries
            ->whereIn('status', [2, 3, 4])
            ->groupBy('stay_date_str')
            ->map->count();

        $batalPerDay = $chartNightEntries
            ->where('status', 0)
            ->groupBy('stay_date_str')
            ->map->count();

        $chartLabels = [];
        $chartDataLunas = [];
        $chartDataBatal = [];

        $cursor = clone $chartStart;
        while ($cursor->lte($chartEnd)) {
            $dateStr = $cursor->format('Y-m-d');
            $chartLabels[] = $hasDateFilter ? $cursor->format('d M') : ($cursor->day . ' ' . $cursor->format('M'));
            $chartDataLunas[] = (int) ($lunasPerDay[$dateStr] ?? 0);
            $chartDataBatal[] = (int) ($batalPerDay[$dateStr] ?? 0);
            $cursor->addDay();
        }

        // Return JSON for AJAX filter request
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'labels' => $chartLabels,
                'lunas' => $chartDataLunas,
                'batal' => $chartDataBatal,
                'monthly_active_bookings' => $monthlyActiveBookings . ' Malam',
                'monthly_active_transactions' => $monthlyActiveTransactions . ' Transaksi',
                'formatted_real_revenue' => 'Rp ' . number_format($monthlyRealRevenue, 0, ',', '.'),
                'formatted_revenue' => 'Rp ' . number_format($monthlyRevenue, 0, ',', '.'),
                'formatted_expense' => 'Rp ' . number_format($monthlyExpense, 0, ',', '.'),
                'formatted_net' => ($netIncome >= 0 ? 'Rp ' : '-Rp ') . number_format(abs($netIncome), 0, ',', '.'),
            ]);
        }

        $stats = [
            'total_rooms' => $totalRooms,
            'active_bookings' => $activeBookings,
            'active_transactions' => $activeTransactions,
            'monthly_active_bookings' => $monthlyActiveBookings,
            'monthly_active_transactions' => $monthlyActiveTransactions,
            'monthly_real_revenue' => $monthlyRealRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'monthly_expense' => $monthlyExpense,
            'net_income' => $netIncome,
            'pending_count' => $pendingCount,
            'pending_transactions' => $pendingTransactions,
        ];

        return view('admin.dashboard.index', compact(
            'stats',
            'currentMonth',
            'currentYear',
            'startDate',
            'endDate',
            'chartLabels',
            'chartDataLunas',
            'chartDataBatal'
        ));
    }

    /**
     * Build expanded per-night report data & summary for PDF and Excel exports.
     */
    private function buildReportData(Request $request): array
    {
        $ctx = $this->resolvePeriodContext($request);
        $periodStart = $ctx['period_start'];
        $periodEnd = $ctx['period_end'];

        $overlappingBookings = $this->fetchOverlappingBookings($periodStart, $periodEnd);
        $nightEntries = Booking::expandNightEntries($overlappingBookings, $periodStart, $periodEnd);

        $expenseQuery = Expense::query();
        if ($periodStart !== null) {
            $expenseQuery->whereDate('tanggal', '>=', $periodStart);
        }
        if ($periodEnd !== null) {
            $expenseQuery->whereDate('tanggal', '<=', $periodEnd);
        }
        $expenses = $expenseQuery->sum('harga');

        $lunasEntries = $nightEntries->whereIn('status', [2, 3]);
        $dpEntries = $nightEntries->where('status', 4);
        $pendingEntries = $nightEntries->where('status', 1);
        $batalEntries = $nightEntries->where('status', 0);

        $lunasRevenue = $lunasEntries->sum('total_price');
        $dpTotal = $dpEntries->sum('total_price');
        $realRevenue = $lunasRevenue + ($dpTotal * 0.5);
        $revenue = $lunasRevenue + $dpTotal;

        $summary = [
            'total' => $nightEntries->count(),
            'total_transactions' => $nightEntries->pluck('booking_id')->unique()->count(),
            'lunas' => $lunasEntries->count(),
            'lunas_transactions' => $lunasEntries->pluck('booking_id')->unique()->count(),
            'dp' => $dpEntries->count(),
            'dp_transactions' => $dpEntries->pluck('booking_id')->unique()->count(),
            'pending' => $pendingEntries->count(),
            'pending_transactions' => $pendingEntries->pluck('booking_id')->unique()->count(),
            'batal' => $batalEntries->count(),
            'batal_transactions' => $batalEntries->pluck('booking_id')->unique()->count(),
            'real_revenue' => $realRevenue,
            'revenue' => $revenue,
            'expense' => $expenses,
            'net_income' => $revenue - $expenses,
        ];

        return [
            'ctx' => $ctx,
            'bookings' => $nightEntries,
            'summary' => $summary,
        ];
    }

    /**
     * Display printable PDF report of monthly / date-filtered bookings (split per night).
     */
    public function reportPdf(Request $request)
    {
        $setting = \App\Models\Setting::first() ?? new \App\Models\Setting([
            'homestay_name' => 'Gedambaan Glamping',
            'address' => 'Pantai Gedambaan, Kotabaru, Kalimantan Selatan',
            'wa_number' => '08776905151',
        ]);

        $report = $this->buildReportData($request);
        $bookings = $report['bookings'];
        $summary = $report['summary'];
        $month = $report['ctx']['month'];
        $year = $report['ctx']['display_year'];
        $monthName = $report['ctx']['month_name'];

        return view('admin.dashboard.report_pdf', compact('setting', 'bookings', 'summary', 'month', 'year', 'monthName'));
    }

    /**
     * Export monthly / date-filtered bookings to beautifully formatted Excel (.xls) file (split per night).
     */
    public function reportExcel(Request $request)
    {
        $setting = \App\Models\Setting::first() ?? new \App\Models\Setting([
            'homestay_name' => 'Gedambaan Glamping',
            'address' => 'Pantai Gedambaan, Kotabaru, Kalimantan Selatan',
        ]);

        $report = $this->buildReportData($request);
        $bookings = $report['bookings'];
        $summary = $report['summary'];
        $year = $report['ctx']['display_year'];
        $monthName = $report['ctx']['month_name'];
        $fileName = 'Laporan_Pemesanan_' . $report['ctx']['file_suffix'] . '.xls';

        return response()->view('admin.dashboard.report_excel', compact(
            'setting', 'bookings', 'summary', 'monthName', 'year'
        ))->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
          ->header('Content-Disposition', "attachment; filename=\"$fileName\"")
          ->header('Pragma', 'no-cache')
          ->header('Cache-Control', 'must-revalidate, post-check=0, pre-check=0')
          ->header('Expires', '0');
    }
}
