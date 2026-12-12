<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A team's decision year: its cards, its time at the table, its checks, its moment and its paragraph.
 *
 * @property int $id
 * @property int $team_id
 * @property int $year
 * @property array<string, mixed>|null $cards
 * @property array<string, int>|null $forecast
 * @property int $minutes_used
 * @property int $checking_used
 * @property list<string>|null $checks
 * @property list<string>|null $revealed
 * @property string|null $moment
 * @property string|null $paragraph
 * @property string|null $feedback
 * @property string|null $feedback_note
 * @property int|null $writing_score
 * @property int $writing_adjustment
 * @property string|null $writing_note
 * @property array{score: int, reason: string}|null $writing_draft
 * @property string|null $writing_draft_note
 * @property list<array{ai: float|null, adjustment: float, reason: string}>|null $grade_parts
 * @property string|null $grade_total
 * @property string|null $grade_feedback
 * @property CarbonImmutable|null $grade_feedback_at
 * @property CarbonImmutable|null $confirmed_at
 * @property int|null $confirmed_by
 */
#[Fillable(['team_id', 'year', 'cards', 'forecast', 'minutes_used', 'checking_used', 'checks', 'revealed', 'moment', 'paragraph', 'feedback', 'feedback_note', 'writing_score', 'writing_adjustment', 'writing_note', 'writing_draft', 'writing_draft_note', 'grade_parts', 'grade_total', 'grade_feedback', 'grade_feedback_at', 'confirmed_at', 'confirmed_by'])]
class TeamYear extends Model
{
    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * The grade out of 10. RW-D69: the four parts' total when the instructor graded by parts; before that, the score
     * plus its adjustment, kept between 0 and 10. Null until the instructor has saved a grade.
     */
    public function writingMark(): ?float
    {
        if ($this->grade_total !== null) {
            return (float) $this->grade_total;
        }

        return $this->writing_score === null ? null : (float) max(0, min(10, $this->writing_score + $this->writing_adjustment));
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cards' => 'array',
            'forecast' => 'array',
            'minutes_used' => 'integer',
            'checking_used' => 'integer',
            'checks' => 'array',
            'revealed' => 'array',
            'writing_score' => 'integer',
            'writing_adjustment' => 'integer',
            'writing_draft' => 'array',
            'grade_parts' => 'array',
            'grade_feedback_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }
}
