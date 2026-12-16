<?php

namespace App\Services\Fx;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The dollar FIX that Banxico sets and the Diario Oficial publishes each business day (FX-01), and the
 * value of the UDI of each day (INV-01). It needs no token; when the source does not answer the app
 * keeps the last value and the manual one (D-17).
 */
final class OfficialFxClient
{
    /** @return list<array{on: string, rate: string}> oldest first; empty when the source does not answer */
    public function usdBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->series((string) config('solvencia.official_fx_url'), $from, $to);
    }

    /** @return list<array{on: string, rate: string}> oldest first; empty when the source does not answer */
    public function udiBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->series((string) config('solvencia.official_udi_url'), $from, $to);
    }

    /** @return list<array{on: string, rate: string}> */
    private function series(string $base, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $url = rtrim($base, '/').'/'.$from->format('d-m-Y').'/'.$to->format('d-m-Y');
        try {
            $response = Http::acceptJson()->timeout(15)->retry(2, 1000, throw: false)->get($url);
        } catch (ConnectionException) {
            return [];
        }
        if (! $response->successful()) {
            return [];
        }

        $rates = [];
        foreach ((array) $response->json('ListaIndicadores', []) as $row) {
            $day = is_array($row) ? (string) ($row['fecha'] ?? '') : '';
            $rate = is_array($row) ? (string) ($row['valor'] ?? '') : '';
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $day, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])
                || preg_match('/^\d{1,3}\.\d{1,6}$/', $rate) !== 1 || bccomp($rate, '0', 6) <= 0) {
                continue;
            }
            $rates[] = ['on' => "{$parts[3]}-{$parts[2]}-{$parts[1]}", 'rate' => $rate];
        }
        usort($rates, fn (array $a, array $b): int => strcmp($a['on'], $b['on']));

        return $rates;
    }
}
