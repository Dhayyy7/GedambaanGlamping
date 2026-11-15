<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    /**
     * Display dedicated management page for custom weekend rates & holidays.
     */
    public function index(Request $request)
    {
        $selectedYear = (int) $request->input('year', date('Y'));
        $search = trim((string) $request->input('search', ''));

        $holidayService = app(HolidayService::class);
        $holidayService->getHolidayDates($selectedYear);

        // Migrate any previously manually-input dates that were mistakenly saved with is_national_holiday = true
        // if their date is not in default national holidays and was created manually
        $defaultDates2025 = array_keys($holidayService->getDefaultHolidays(2025));
        $defaultDates2026 = array_keys($holidayService->getDefaultHolidays(2026));
        $defaultDates2027 = array_keys($holidayService->getDefaultHolidays(2027));
        $knownNationalDates = array_merge($defaultDates2025, $defaultDates2026, $defaultDates2027);

        Holiday::where('is_national_holiday', true)
            ->whereNotIn('date', $knownNationalDates)
            ->update(['is_national_holiday' => false]);

        // Custom weekend / special rate dates (is_national_holiday = false)
        $customQuery = Holiday::where('is_national_holiday', false);
        if ($search !== '') {
            $customQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('date', 'like', "%{$search}%");
            });
        }
        $customHolidays = $customQuery
            ->orderBy('date', 'desc')
            ->get();

        // National holidays for the selected year
        $nationalQuery = Holiday::where('is_national_holiday', true)
            ->whereYear('date', $selectedYear);
        if ($search !== '') {
            $nationalQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('date', 'like', "%{$search}%");
            });
        }
        $nationalHolidays = $nationalQuery
            ->orderBy('date', 'asc')
            ->get();

        $availableYears = Holiday::selectRaw('YEAR(date) as year')
            ->distinct()
            ->orderBy('year', 'asc')
            ->pluck('year')
            ->toArray();

        $currentYear = (int) date('Y');
        foreach ([$currentYear - 1, $currentYear, $currentYear + 1] as $yr) {
            if (!in_array($yr, $availableYears)) {
                $availableYears[] = $yr;
            }
        }
        sort($availableYears);

        return view('admin.holidays.index', compact(
            'customHolidays',
            'nationalHolidays',
            'selectedYear',
            'availableYears',
            'search',
            'knownNationalDates'
        ));
    }

    /**
     * Store a newly created custom holiday / special weekend rate date (supports single date or date range).
     */
    public function store(Request $request)
    {
        $request->validate([
            'date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:date'],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'end_date.after_or_equal' => 'Sampai Tanggal harus sama atau setelah Tanggal Mulai.',
            'name.required' => 'Keterangan tanggal weekend / libur wajib diisi.',
        ]);

        $startDate = Carbon::parse($request->input('date'))->startOfDay();
        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))->startOfDay()
            : $startDate->copy();

        if ($startDate->diffInDays($endDate) > 60) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Rentang tanggal sekali input maksimal 60 hari.');
        }

        $holidayService = app(HolidayService::class);
        $yearsToClear = [];
        $savedCount = 0;

        for ($curr = $startDate->copy(); $curr->lte($endDate); $curr->addDay()) {
            $dateStr = $curr->format('Y-m-d');
            Holiday::updateOrCreate(
                ['date' => $dateStr],
                [
                    'name' => $request->input('name'),
                    'is_national_holiday' => false,
                ]
            );
            $yearsToClear[(int) $curr->year] = true;
            $savedCount++;
        }

        foreach (array_keys($yearsToClear) as $yr) {
            $holidayService->clearCache($yr);
        }

        $msg = $savedCount > 1
            ? "{$savedCount} tanggal rate weekend khusus berhasil disimpan ke daftar!"
            : 'Tanggal rate weekend / libur khusus berhasil disimpan ke daftar!';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Update an existing holiday / special rate date.
     */
    public function update(Request $request, Holiday $holiday)
    {
        $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date,' . $holiday->id],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'date.unique' => 'Tanggal tersebut sudah digunakan pada data lain.',
            'name.required' => 'Keterangan wajib diisi.',
        ]);

        $oldYear = (int) Carbon::parse($holiday->date)->year;

        $holiday->update([
            'date' => $request->input('date'),
            'name' => $request->input('name'),
            'is_national_holiday' => false,
        ]);

        $newYear = (int) Carbon::parse($holiday->date)->year;
        $holidayService = app(HolidayService::class);
        $holidayService->clearCache($oldYear);
        if ($newYear !== $oldYear) {
            $holidayService->clearCache($newYear);
        }

        return redirect()->back()->with('success', 'Data tanggal weekend / libur khusus berhasil diperbarui!');
    }

    /**
     * Remove the specified holiday date.
     */
    public function destroy(Holiday $holiday)
    {
        $year = (int) Carbon::parse($holiday->date)->year;
        $holiday->delete();

        // Clear holiday cache for the year
        app(HolidayService::class)->clearCache($year);

        return redirect()->back()->with('success', 'Tanggal libur/rate weekend khusus berhasil dihapus!');
    }
}
