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

    public function withReplacement(int $replacesTransactionId, string $clientUuid): self
    {
        return new self(
            $this->ledgerId, $this->type, $this->occurredOn, $this->postings, $clientUuid,
            $this->envelopeLines, $this->paymentLines, $this->planned, $this->note,
            $this->transferGroupId, $this->installment, $replacesTransactionId,
        );
    }
}
