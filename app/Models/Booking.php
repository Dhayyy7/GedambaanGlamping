<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Collection;

#[Fillable([
    'room_id',
    'booking_code',
    'customer_name',
    'customer_address',
    'customer_phone',
    'customer_sosmed',
    'check_in_date',
    'check_out_date',
    'total_nights',
    'room_price',
    'discount',
    'admin_discount',
    'total_price',
    'status',
    'expired_at',
    'extra_facilities'
])]
class Booking extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'expired_at' => 'datetime',
            'status' => 'integer',
            'admin_discount' => 'float',
            'extra_facilities' => 'array',
        ];
    }

    /**
     * Get the room that owns the booking.
     */
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get Status Label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            4 => 'DP 50%',
            3 => 'Selesai (Completed)',
            2 => 'Lunas',
            1 => 'Menunggu Pembayaran (Pending)',
            0 => 'Dibatalkan / Expired',
            default => 'Pending',
        };
    }

    /**
     * Get Status Badge HTML Class & Style
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            4 => ['label' => 'DP 50%', 'bg' => '#f3e8ff', 'color' => '#7e22ce', 'icon' => 'fa-coins'],
            3 => ['label' => 'Selesai', 'bg' => '#dbeafe', 'color' => '#1e40af', 'icon' => 'fa-flag-checkered'],
            2 => ['label' => 'Lunas', 'bg' => '#dcfce7', 'color' => '#166534', 'icon' => 'fa-circle-check'],
            1 => ['label' => 'Pending (WA)', 'bg' => '#fef3c7', 'color' => '#b45309', 'icon' => 'fa-clock'],
            0 => ['label' => 'Dibatalkan', 'bg' => '#fee2e2', 'color' => '#991b1b', 'icon' => 'fa-circle-xmark'],
            default => ['label' => 'Pending', 'bg' => '#f1f5f9', 'color' => '#475569', 'icon' => 'fa-question-circle'],
        };
    }

    /**
     * Split this booking into per-night entries so multi-night stays are accounted per day.
     *
     * @param array<string, int>|null $holidaySet Map of 'Y-m-d' => index for fast holiday lookups
     * @return array<int, object>
     */
    public function getNightlyBreakdown(?array $holidaySet = null): array
    {
        if ($holidaySet === null) {
            $holidaySet = array_flip(
                Holiday::pluck('date')
                    ->map(fn($d) => $d instanceof Carbon ? $d->format('Y-m-d') : Carbon::parse($d)->format('Y-m-d'))
                    ->toArray()
            );
        }

        $checkIn = $this->check_in_date ? Carbon::parse($this->check_in_date)->startOfDay() : null;
        $checkOut = $this->check_out_date ? Carbon::parse($this->check_out_date)->startOfDay() : null;

        $weekdayBase = (float) ($this->room_price > 0 ? $this->room_price : ($this->room->price ?? 0));
        $weekendBase = (float) (($this->room && $this->room->weekend_price > 0) ? $this->room->weekend_price : $weekdayBase);

        $rawNights = [];
        if ($checkIn && $checkOut && $checkOut->gt($checkIn)) {
            for ($dt = $checkIn->copy(); $dt->lt($checkOut); $dt->addDay()) {
                $dateStr = $dt->format('Y-m-d');
                $isWeekendOrHoliday = in_array($dt->dayOfWeek, [5, 6], true) || isset($holidaySet[$dateStr]);
                $rawNights[] = [
                    'stay_date' => $dt->copy(),
                    'is_weekend' => $isWeekendOrHoliday,
                    'weight' => $isWeekendOrHoliday ? $weekendBase : $weekdayBase,
                ];
            }
        } else {
            $fallbackDate = $checkIn ?? ($this->created_at ? Carbon::parse($this->created_at)->startOfDay() : Carbon::today());
            $dateStr = $fallbackDate->format('Y-m-d');
            $isWeekendOrHoliday = in_array($fallbackDate->dayOfWeek, [5, 6], true) || isset($holidaySet[$dateStr]);
            $rawNights[] = [
                'stay_date' => $fallbackDate->copy(),
                'is_weekend' => $isWeekendOrHoliday,
                'weight' => $isWeekendOrHoliday ? $weekendBase : $weekdayBase,
            ];
        }

        $totalNights = count($rawNights);
        $bookingTotal = (float) $this->total_price;

        $extraTotal = 0.0;
        if (is_array($this->extra_facilities)) {
            foreach ($this->extra_facilities as $ef) {
                $extraTotal += (float) ($ef['price'] ?? 0);
            }
        }

        $hasSeparateExtra = $extraTotal > 0 && $extraTotal <= $bookingTotal;
        $roomTotalPool = $hasSeparateExtra ? ($bookingTotal - $extraTotal) : $bookingTotal;
        $totalWeight = array_sum(array_column($rawNights, 'weight'));

        $entries = [];
        $allocatedTotal = 0.0;

        foreach ($rawNights as $idx => $night) {
            if ($idx === $totalNights - 1) {
                $nightPrice = max(0.0, $bookingTotal - $allocatedTotal);
            } else {
                if ($totalWeight > 0) {
                    $roomPart = round($roomTotalPool * ($night['weight'] / $totalWeight), 0);
                } else {
                    $roomPart = round($roomTotalPool / $totalNights, 0);
                }
                $extraPart = $hasSeparateExtra ? round($extraTotal / $totalNights, 0) : 0.0;
                $nightPrice = $roomPart + $extraPart;
                $allocatedTotal += $nightPrice;
            }

            $stayCarbon = $night['stay_date'];
            $entries[] = (object) [
                'booking' => $this,
                'booking_id' => $this->id,
                'booking_code' => $this->booking_code,
                'customer_name' => $this->customer_name,
                'customer_phone' => $this->customer_phone,
                'room' => $this->room,
                'status' => $this->status,
                'admin_discount' => $this->admin_discount,
                'extra_facilities' => $this->extra_facilities,
                'created_at' => $this->created_at,
                'stay_date' => $stayCarbon->copy(),
                'stay_date_str' => $stayCarbon->format('Y-m-d'),
                'check_in_date' => $stayCarbon->copy(),
                'check_out_date' => $stayCarbon->copy()->addDay(),
                'night_number' => $idx + 1,
                'original_total_nights' => $totalNights,
                'total_nights' => 1,
                'total_price' => $nightPrice,
                'original_total_price' => $bookingTotal,
                'is_weekend_rate' => $night['is_weekend'],
            ];
        }

        return $entries;
    }

    /**
     * Expand a collection of bookings into per-night entries, optionally filtered by stay date range.
     *
     * @param iterable<Booking> $bookings
     * @param string|null $periodStart Inclusive 'Y-m-d'
     * @param string|null $periodEnd Inclusive 'Y-m-d'
     * @param array<string, int>|null $holidaySet Optional preloaded holiday map
     * @return Collection<int, object>
     */
    public static function expandNightEntries(iterable $bookings, ?string $periodStart = null, ?string $periodEnd = null, ?array $holidaySet = null): Collection
    {
        if ($holidaySet === null) {
            $holidaySet = array_flip(
                Holiday::pluck('date')
                    ->map(fn($d) => $d instanceof Carbon ? $d->format('Y-m-d') : Carbon::parse($d)->format('Y-m-d'))
                    ->toArray()
            );
        }

        $entries = collect();
        foreach ($bookings as $booking) {
            foreach ($booking->getNightlyBreakdown($holidaySet) as $entry) {
                $dateStr = $entry->stay_date_str;
                if ($periodStart !== null && $dateStr < $periodStart) {
                    continue;
                }
                if ($periodEnd !== null && $dateStr > $periodEnd) {
                    continue;
                }
                $entries->push($entry);
            }
        }

        return $entries->sortBy(function ($entry) {
            $roomCode = strtoupper(trim((string) ($entry->room->code ?? '')));
            $naturalRoomCode = preg_replace_callback(
                '/\d+/',
                fn($m) => str_pad($m[0], 6, '0', STR_PAD_LEFT),
                $roomCode
            );
            if ($naturalRoomCode === '' || $naturalRoomCode === null) {
                $naturalRoomCode = 'ZZZZZZ';
            }

            return $entry->stay_date_str
                . '_' . $naturalRoomCode
                . '_' . str_pad((string) $entry->booking_id, 10, '0', STR_PAD_LEFT)
                . '_' . str_pad((string) $entry->night_number, 4, '0', STR_PAD_LEFT);
        })->values();
    }
}
