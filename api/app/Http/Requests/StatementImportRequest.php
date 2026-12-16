<?php

namespace App\Http\Requests;

use App\Services\Imports\StatementRow;
use Illuminate\Validation\Validator;

/** IMP-01: the lines of a statement, as the app read them from the CSV. */
final class StatementImportRequest extends PersonalLedgerRequest
{
    public const MAX_ROWS = 500;

    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'rows' => ['required', 'array', 'min:1', 'max:'.self::MAX_ROWS],
            'rows.*' => ['array'],
            'rows.*.on' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:'.$this->today()->toDateString(),
                'after_or_equal:'.$this->today()->subYears(2)->toDateString(),
            ],
            'rows.*.description' => ['required', 'string', 'max:140'],
            'rows.*.cents' => ['required', 'integer', 'not_in:0', 'min:-10000000000', 'max:10000000000'],
            'rows.*.include' => ['sometimes', 'boolean'],
            'rows.*.category_id' => ['nullable', 'integer'],
            'rows.*.client_uuid' => ['nullable', 'uuid'],
        ];
    }

    /** One query for every category of the file, instead of one per line. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $ids = collect((array) $this->input('rows', []))->map(fn (mixed $row): mixed => is_array($row) ? ($row['category_id'] ?? null) : null)
                ->filter(fn (mixed $id): bool => is_int($id))->unique()->values();
            if ($ids->isEmpty()) {
                return;
            }
            $found = $this->ledger()->categories()->whereNull('system_key')->whereNull('archived_at')->whereIn('id', $ids)->count();
            if ($found !== $ids->count()) {
                $validator->errors()->add('rows', __('One of the categories is not part of this ledger.'));
            }
        }];
    }

    /** @return list<StatementRow> */
    public function rows(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = array_values((array) $this->validated('rows'));
        $ids = array_values(array_filter(array_map(fn (array $row): mixed => $row['category_id'] ?? null, $rows), fn (mixed $id): bool => is_int($id)));
        $categories = $this->ledger()->categories()->whereIn('id', $ids)->get()->keyBy('id');

        return array_map(fn (array $row): StatementRow => new StatementRow(
            (string) $row['on'],
            trim((string) $row['description']),
            (int) $row['cents'],
            (bool) ($row['include'] ?? false),
            isset($row['category_id']) ? $categories->get((int) $row['category_id']) : null,
            isset($row['client_uuid']) ? (string) $row['client_uuid'] : null,
        ), $rows);
    }
}
