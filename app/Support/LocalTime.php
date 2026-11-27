<?php

namespace App\Support;

use Illuminate\Http\Request;
use DateTimeZone;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LocalTime
{
    public static function zone(Request $request): string
    {
        $timezone = $request->user()?->timezone ?? $request->cookie('ramza_timezone');

        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? $timezone : 'UTC';
    }

    public static function fromInput(Request $request, string $field, string $value): CarbonImmutable
    {
        $format = 'Y-m-d\TH:i';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value)) {
            return CarbonImmutable::parse($value)->utc();
        }
        $date = CarbonImmutable::createFromFormat('!'.$format, $value, self::zone($request));
        if (!$date || $date->format($format) !== $value) {
            throw ValidationException::withMessages([$field => 'Choose a valid time in your time zone.']);
        }

        return $date->utc();
    }
}
