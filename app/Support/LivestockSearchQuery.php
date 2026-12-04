<?php

namespace App\Support;

class LivestockSearchQuery
{
    /**
     * @return array{min: int|null, max: int|null, terms: string, species: 'cow'|'goat'|'all'}
     */
    public static function parse(string $query): array
    {
        $mentionsCows = preg_match('/\bsapi\b/iu', $query) === 1;
        $mentionsGoats = preg_match('/\bkambing\b/iu', $query) === 1;
        $species = match (true) {
            $mentionsCows && ! $mentionsGoats => 'cow',
            $mentionsGoats && ! $mentionsCows => 'goat',
            default => 'all',
        };
        $minimum = null;
        $maximum = null;
        $remaining = $query;
        $pattern = '/(?<start>[\d.,]+)(?:\s*(?<start_unit>juta|jt|ribu|rb|k|j|m))?\s*(?:sampai|s\/d|hingga|to|[-–—])\s*(?<end>[\d.,]+)(?:\s*(?<end_unit>juta|jt|ribu|rb|k|j|m))?/iu';

        if (preg_match($pattern, $query, $matches, PREG_OFFSET_CAPTURE)) {
            $startUnit = $matches['start_unit'][0] ?: null;
            $endUnit = $matches['end_unit'][0] ?: null;
            $inheritedUnit = $startUnit ?? $endUnit;
            $start = self::amount($matches['start'][0], $startUnit ?? $inheritedUnit);
            $end = self::amount($matches['end'][0], $endUnit ?? $inheritedUnit);

            if (is_finite($start) && is_finite($end) && max($start, $end) <= 999_999_999_999) {
                $minimum = (int) round(min($start, $end));
                $maximum = (int) round(max($start, $end));
                $remaining = substr_replace($query, ' ', $matches[0][1], strlen($matches[0][0]));
            }
        }

        $remaining = preg_replace(
            '/\b(?:kambing(?:\s+kurban)?|sapi|ternak|kurban|yang|harganya?|seharga|harga|kisaran|sekitar|budget|anggaran|untuk|saya|cari|carikan|tolong|antara|dengan|di|dari|mulai|dan|atau|ekor|murah|mahal)\b/iu',
            ' ',
            $remaining,
        ) ?? $remaining;
        $terms = preg_replace('/[^\p{L}\p{N}-]+/u', ' ', $remaining) ?? $remaining;

        return [
            'min' => $minimum,
            'max' => $maximum,
            'terms' => trim($terms),
            'species' => $species,
        ];
    }

    private static function amount(string $number, ?string $unit): float
    {
        $number = str_replace(' ', '', $number);
        $separatorCount = substr_count($number, '.') + substr_count($number, ',');
        $hasRepeatedGrouping = $separatorCount > 1
            && preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $number) === 1;

        if ($hasRepeatedGrouping) {
            $normalized = str_replace(['.', ','], '', $number);
        } elseif (str_contains($number, '.') && str_contains($number, ',')) {
            $lastDot = strrpos($number, '.');
            $lastComma = strrpos($number, ',');

            if ($lastComma > $lastDot) {
                $normalized = str_replace('.', '', $number);
                $normalized = str_replace(',', '.', $normalized);
            } else {
                $normalized = str_replace(',', '', $number);
            }
        } elseif ($separatorCount === 1) {
            $separator = str_contains($number, ',') ? ',' : '.';
            $lastDigits = strlen(substr($number, strrpos($number, $separator) + 1));
            $isThousands = $unit === null && $lastDigits === 3;

            $normalized = $isThousands
                ? str_replace($separator, '', $number)
                : str_replace(',', '.', $number);
        } else {
            $normalized = $number;
        }

        $multiplier = match (strtolower((string) $unit)) {
            'juta', 'jt', 'j', 'm' => 1_000_000,
            'ribu', 'rb', 'k' => 1_000,
            default => 1,
        };

        return (float) $normalized * $multiplier;
    }
}
