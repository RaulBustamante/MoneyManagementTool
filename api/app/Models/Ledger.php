<?php

namespace App\Models;

use App\Enums\LedgerType;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'type', 'name', 'base_currency', 'setup_step', 'setup_completed_at', 'income_tax_bp', 'owner_draw_bp', 'profit_bp', 'level', 'level_reached_on'])]
class Ledger extends Model
{
    use SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['base_currency' => 'MXN', 'setup_step' => 0, 'income_tax_bp' => 100, 'owner_draw_bp' => 3000, 'profit_bp' => 1000, 'level' => 1];

    protected static function booted(): void
    {
        static::addGlobalScope(new OwnedByAuthenticatedUser);
    }

    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'setup_step' => 'integer',
            'setup_completed_at' => 'datetime',
            'income_tax_bp' => 'integer',
            'owner_draw_bp' => 'integer',
            'profit_bp' => 'integer',
            'level' => 'integer',
            'level_reached_on' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Account, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /** @return HasMany<Client, $this> */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    /** @return HasMany<WealthGoal, $this> */
    public function wealthGoals(): HasMany
    {
        return $this->hasMany(WealthGoal::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /** @return HasMany<Debt, $this> */
    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    /** @return HasMany<CardStatement, $this> */
    public function statements(): HasMany
    {
        return $this->hasMany(CardStatement::class);
    }

    /** @return HasMany<ScheduledPayment, $this> */
    public function scheduledPayments(): HasMany
    {
        return $this->hasMany(ScheduledPayment::class);
    }

    /** @return HasMany<Envelope, $this> */
    public function envelopes(): HasMany
    {
        return $this->hasMany(Envelope::class);
    }

    /** @return HasMany<Benefit, $this> */
    public function benefits(): HasMany
    {
        return $this->hasMany(Benefit::class);
    }

    /** @return HasMany<WishItem, $this> */
    public function wishItems(): HasMany
    {
        return $this->hasMany(WishItem::class);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return HasOne<PaySchedule, $this> */
    public function paySchedule(): HasOne
    {
        return $this->hasOne(PaySchedule::class);
    }

    public function isPersonal(): bool
    {
        return $this->type === LedgerType::Personal;
    }

    public function ownerId(): int
    {
        return (int) $this->user_id;
    }
}
