<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Days and months as people in Ethiopia live them (config nacvs.timezone), for dashboard
 * counts. Timestamps are stored in UTC, so a day here is the UTC range from local midnight
 * to the next local midnight: 21:00 UTC the evening before until 21:00 UTC.
 */
class LocalDay
{
    public static function zone(): string
    {
        return config('nacvs.timezone', 'Africa/Addis_Ababa');
    }

    /** Today's date in Ethiopia (midnight, local time). */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zone())->startOfDay();
    }

    /** [start, end) in UTC for one local day, for whereBetween-style filters. */
    public static function range(CarbonImmutable $localDay): array
    {
        $start = $localDay->startOfDay();

        return [self::utc($start), self::utc($start->addDay())];
    }

    /** [start, end) in UTC for the local month containing $localDay. */
    public static function monthRange(CarbonImmutable $localDay): array
    {
        $start = $localDay->startOfMonth();

        return [self::utc($start), self::utc($start->addMonth())];
    }

    /** UTC moment where a local time starts, as stored in the database. */
    public static function utc(CarbonImmutable $local): string
    {
        return $local->utc()->toDateTimeString();
    }

    /**
     * SQL for the local date (Y-m-d) of a stored UTC column, for GROUP BY. Ethiopia has no
     * daylight saving, so today's offset holds for the whole range a dashboard shows.
     */
    public static function dateSql(string $column): string
    {
        $minutes = (int) (CarbonImmutable::now(self::zone())->getOffset() / 60);

        return match (DB::connection()->getDriverName()) {
            'sqlite' => "date({$column}, '{$minutes} minutes')",
            'pgsql'  => "DATE({$column} + INTERVAL '{$minutes} minutes')",
            default  => "DATE(DATE_ADD({$column}, INTERVAL {$minutes} MINUTE))",
        };
    }
}
