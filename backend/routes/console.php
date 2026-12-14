<?php

use App\Services\Booking\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:purge-expired', function (BookingService $bookingService) {
    $count = $bookingService->purgeExpiredBookings();
    $this->info("Berhasil membersihkan {$count} booking pending yang kedaluwarsa.");
})->purpose('Membersihkan booking pending yang telah melewati batas waktu pembayaran');

Schedule::command('bookings:purge-expired')->hourly()->withoutOverlapping();
