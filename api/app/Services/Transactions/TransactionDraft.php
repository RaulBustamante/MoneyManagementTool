<?php

namespace App\Services\Transactions;

use App\Enums\TransactionType;

final readonly class TransactionDraft
{
    /**
     * @param  list<PostingLine>  $postings
     * @param  list<EnvelopeLine>  $envelopeLines
     * @param  list<PaymentLine>  $paymentLines
     */
    public function __construct(
        public int $ledgerId,
        public TransactionType $type,
        public string $occurredOn,
        public array $postings,
        public string $clientUuid,
        public array $envelopeLines = [],
        public array $paymentLines = [],
        public ?bool $planned = null,
        public ?string $note = null,
        public ?string $transferGroupId = null,
        public ?InstallmentSpec $installment = null,
        public ?int $replacesTransactionId = null,
    ) {}

    public function replacing(int $transactionId): self
    {
        return new self(
            $this->ledgerId, $this->type, $this->occurredOn, $this->postings, $this->clientUuid,
            $this->envelopeLines, $this->paymentLines, $this->planned, $this->note,
            $this->transferGroupId, $this->installment, $transactionId,
        );
    }

    /**
     * The same movement, settling other commitments or drawing from other envelopes.
     *
     * @param  list<PaymentLine>  $paymentLines
     * @param  list<EnvelopeLine>  $envelopeLines
     */
    public function settling(array $paymentLines, array $envelopeLines): self
    {
        return new self(
            $this->ledgerId, $this->type, $this->occurredOn, $this->postings, $this->clientUuid,
            $envelopeLines, $paymentLines, $this->planned, $this->note,
            $this->transferGroupId, $this->installment, $this->replacesTransactionId,
        );
    }

    /**
     * What the person asked for, so a replay with the same client uuid can be told apart from a
     * different transaction (OFF-02). Envelope and payment lines are left out on purpose: they are
     * derived from the state at the time, which the first attempt already changed.
     */
    public function fingerprint(): string
    {
        $postings = array_map(
            fn (PostingLine $line) => [$line->accountId, $line->categoryId, $line->amountCents, $line->currency, $line->mxnCents()],
            $this->postings,
        );

        return hash('sha256', (string) json_encode([
            $this->ledgerId, $this->type->value, $this->occurredOn, $postings,
            $this->installment?->months, $this->installment?->totalCents, $this->planned, $this->note,
        ]));
    }
}
