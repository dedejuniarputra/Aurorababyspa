<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingSchedule extends Model
{
    public const DEFAULT_START_HOUR = 9;

    public const DEFAULT_END_HOUR = 20;

    protected $fillable = [
        'start_hour',
        'end_hour',
        'disabled_hours',
        'date_overrides',
        'max_slots_per_time',
    ];

    protected function casts(): array
    {
        return [
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'disabled_hours' => 'array',
            'date_overrides' => 'array',
            'max_slots_per_time' => 'integer',
        ];
    }

    /**
     * Return the active schedule row or create/default to 09:00 - 20:00.
     */
    public static function current(): self
    {
        $row = static::query()->first();

        if ($row) {
            return $row;
        }

        return static::query()->create([
            'start_hour' => self::DEFAULT_START_HOUR,
            'end_hour' => self::DEFAULT_END_HOUR,
            'disabled_hours' => [],
            'date_overrides' => [],
            'max_slots_per_time' => Booking::MAX_SLOTS_PER_TIME,
        ]);
    }

    /**
     * Sanitize per-date closure overrides keyed by YYYY-MM-DD.
     *
     * @param  array<string, mixed>  $rawOverrides
     * @return array<string, array{closed: bool, disabled_hours: list<int>}>
     */
    public static function sanitizeDateOverrides(array $rawOverrides, ?int $startHour = null, ?int $endHour = null): array
    {
        $minHour = $startHour ?? 6;
        $maxHour = $endHour ?? 22;
        $sanitized = [];

        foreach ($rawOverrides as $date => $entry) {
            $dateKey = (string) $date;
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey) || ! is_array($entry)) {
                continue;
            }

            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateKey);
            if (! $parsed || $parsed->format('Y-m-d') !== $dateKey) {
                continue;
            }

            $closed = (bool) ($entry['closed'] ?? false);
            $hours = array_values(array_unique(array_filter(
                array_map('intval', is_array($entry['disabled_hours'] ?? null) ? $entry['disabled_hours'] : []),
                static fn (int $hour): bool => $hour >= $minHour && $hour <= $maxHour,
            )));
            sort($hours);

            if (! $closed && count($hours) === 0) {
                continue;
            }

            $sanitized[$dateKey] = [
                'closed' => $closed,
                'disabled_hours' => $closed ? [] : $hours,
            ];
        }

        ksort($sanitized);

        return $sanitized;
    }

    /**
     * @return array<string, array{closed: bool, disabled_hours: list<int>}>
     */
    public function normalizedDateOverrides(): array
    {
        return static::sanitizeDateOverrides(
            is_array($this->date_overrides) ? $this->date_overrides : [],
            (int) $this->start_hour,
            (int) $this->end_hour,
        );
    }

    public function isDateClosed(string $date): bool
    {
        $overrides = $this->normalizedDateOverrides();

        return (bool) ($overrides[$date]['closed'] ?? false);
    }

    /**
     * Return hourly slots inside the configured range, optionally filtered for a specific YYYY-MM-DD date.
     *
     * @return list<string>
     */
    public function timeSlots(?string $date = null): array
    {
        if ($date !== null && $this->isDateClosed($date)) {
            return [];
        }

        $disabled = array_map('intval', $this->disabled_hours ?? []);
        if ($date !== null) {
            $overrides = $this->normalizedDateOverrides();
            $disabled = array_values(array_unique(array_merge(
                $disabled,
                $overrides[$date]['disabled_hours'] ?? [],
            )));
        }

        $slots = [];
        for ($hour = (int) $this->start_hour; $hour <= (int) $this->end_hour; $hour++) {
            if (! in_array($hour, $disabled, true)) {
                $slots[] = sprintf('%02d:00', $hour);
            }
        }

        return $slots;
    }

    public function rangeLabel(): string
    {
        return sprintf('%02d:00 - %02d:00', (int) $this->start_hour, (int) $this->end_hour);
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        $overrides = $this->normalizedDateOverrides();

        return [
            'start_hour' => (int) $this->start_hour,
            'end_hour' => (int) $this->end_hour,
            'disabled_hours' => array_values(array_map('intval', $this->disabled_hours ?? [])),
            'date_overrides' => count($overrides) > 0 ? $overrides : new \stdClass(),
            'max_slots_per_time' => (int) $this->max_slots_per_time,
            'time_slots' => $this->timeSlots(),
            'range_label' => $this->rangeLabel(),
        ];
    }
}

