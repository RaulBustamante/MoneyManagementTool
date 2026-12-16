<?php

namespace App\Services\Imports;

use Illuminate\Support\Str;

/**
 * Keyed hashes, so the database can recognize a statement line without keeping its text (D-07).
 */
final class ImportKeys
{
    /**
     * The same line of the same account always gets the same key; two identical lines of one file
     * (two coffees on the same day) are told apart by their order.
     *
     * @param  list<StatementRow>  $rows
     * @return list<string>
     */
    public function keys(int $accountId, array $rows): array
    {
        $seen = [];
        $keys = [];
        foreach ($rows as $row) {
            $content = implode('|', [$accountId, $row->on, $row->cents, $this->words($row->description)]);
            $seen[$content] = ($seen[$content] ?? -1) + 1;
            $keys[] = $this->hash("{$content}|{$seen[$content]}");
        }

        return $keys;
    }

    /** The description without numbers, so "OXXO 1234" and "OXXO 5678" suggest the same category. */
    public function label(string $description): string
    {
        return $this->hash((string) preg_replace('/\s+/', ' ', trim((string) preg_replace('/\d+/', ' ', $this->words($description)))));
    }

    private function words(string $description): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($description))));
    }

    private function hash(string $text): string
    {
        return hash_hmac('sha256', $text, (string) config('app.key'));
    }
}
