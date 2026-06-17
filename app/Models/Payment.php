<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Payment extends Model
{
    protected static string $table = 'payments';
    protected static array $fillable = ['booking_id', 'amount', 'payment_date', 'mode', 'reference', 'notes', 'created_by'];

    public static function forBooking(int $bookingId): array
    {
        return self::query()->where('booking_id', $bookingId)->orderBy('payment_date', 'DESC')->get();
    }

    public static function collectedForBooking(int $bookingId): float
    {
        return self::query()->where('booking_id', $bookingId)->sum('amount');
    }
}
