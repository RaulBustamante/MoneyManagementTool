<?php

namespace App\Services\Cycles;

use App\Models\Cycle;

/**
 * Everything a week says about itself: its figures, where the unplanned money went and the three
 * questions. `keep` is what its snapshot stores, only ids and amounts; `read` puts the names back.
 */
final class WeekReport
{
    public function __construct(
        private readonly WeekFiguresService $_figures,
        private readonly UnplannedPareto $_pareto,
        private readonly WeekQuestionsService $_questions,
        private readonly WeekLabels $_labels,
    ) {}

    /** @return array<string, mixed> */
    public function keep(int $ledgerId, EndedWeek $week, ?Cycle $lastClosed): array
    {
        $late = $lastClosed === null ? new WeekFigures : $this->_figures->changedSince($ledgerId, $lastClosed);

        return [
            ...$week->toArray(),
            ...$this->_figures->between($ledgerId, $week->from, $week->to)->toArray(),
            'leftover_cents' => $week->leftoverCents,
            'late' => $late->toArray(),
            'pareto' => $this->_pareto->between($ledgerId, $week->from, $week->to),
            'questions' => $this->_questions->answer($ledgerId, $week),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $weeks
     * @return list<array<string, mixed>>
     */
    public function read(int $ledgerId, array $weeks): array
    {
        return $this->_labels->apply($ledgerId, $weeks);
    }

    /**
     * The week being reviewed also shows what the person wrote next to each expense (MOV-07).
     *
     * @param  array<string, mixed>  $week
     * @return array<string, mixed>
     */
    public function readWithNotes(int $ledgerId, array $week): array
    {
        $week = $this->read($ledgerId, [$week])[0];
        $notes = $this->_pareto->notes($ledgerId, $week['from'], $week['to']);
        $week['pareto'] = array_map(fn (array $item): array => [...$item, 'notes' => $notes[$item['id']] ?? []], $week['pareto']);

        return $week;
    }
}
