<?php

namespace App\Http\Requests;

use App\Enums\LedgerType;
use App\Models\Account;
use App\Models\Ledger;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Sent from the business ledger: which account of each ledger takes part (LIB-04).
 */
final class OwnerTransferRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'business_account_id' => ['required', $this->ownAccount()],
            'personal_account_id' => ['required', $this->ownPersonalAccount()],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'client_uuid' => $this->clientUuid(),
        ];
    }

    public function personalAccount(): Account
    {
        return $this->personalLedger()->accounts()->findOrFail($this->integer('personal_account_id'));
    }

    private function ownPersonalAccount(): Exists
    {
        return Rule::exists('accounts', 'id')
            ->where('ledger_id', $this->personalLedger()->id)
            ->whereNull('system_key')->whereNull('archived_at')->whereNull('deleted_at');
    }

    private function personalLedger(): Ledger
    {
        return Ledger::query()->where('user_id', $this->user()->id)->where('type', LedgerType::Personal->value)->firstOrFail();
    }
}
