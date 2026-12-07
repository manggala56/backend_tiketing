<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Schedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredBookings extends Command
{
    protected $signature = 'bookings:release-expired';

    protected $description = 'Release seat quotas for locked bookings whose 3-minute payment window has expired.';

    public function handle(): int
    {
        $expiredIds = Booking::query()
            ->where('status', Booking::STATUS_LOCKED)
            ->where('lock_expires_at', '<=', now())
            ->pluck('id');

        $releasedCount = 0;

        foreach ($expiredIds as $bookingId) {
            $released = DB::transaction(function () use ($bookingId): int {
                /** @var Booking|null $booking */
                $booking = Booking::query()
                    ->where('id', $bookingId)
                    ->lockForUpdate()
                    ->first();

                if (! $booking || $booking->status !== Booking::STATUS_LOCKED || $booking->lock_expires_at->isFuture()) {
                    return 0;
                }

                $schedule = Schedule::query()
                    ->where('id', $booking->schedule_id)
                    ->lockForUpdate()
                    ->first();

                if ($schedule) {
                    $schedule->increment('available_quota', $booking->pax_count);
                }

                $booking->update([
                    'status' => Booking::STATUS_EXPIRED,
                ]);

                return 1;
            });

            $releasedCount += $released;
        }

        $this->info("Released {$releasedCount} expired booking(s).");

        return self::SUCCESS;
    }
}
