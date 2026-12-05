<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A question an instructor asked Claude on an instructor page, with what Claude looked up and the answer shown.
 *
 * @property int $id
 * @property int $section_id
 * @property int|null $user_id
 * @property string $page
 * @property string $question
 * @property string|null $answer
 * @property string $status
 * @property list<array{label: string, returned: string}>|null $lookups
 * @property list<string>|null $dropped
 * @property int $figures_checked
 * @property int $input_tokens
 * @property int $output_tokens
 * @property string $cost_usd
 * @property string|null $model
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['section_id', 'user_id', 'page', 'question', 'answer', 'status', 'lookups', 'dropped', 'figures_checked', 'input_tokens', 'output_tokens', 'cost_usd', 'model'])]
class FacultyQuestion extends Model
{
    public const PENDING = 'pending';

    public const SHOWN = 'shown';

    public const DROPPED = 'dropped';

    protected function casts(): array
    {
        return ['lookups' => 'array', 'dropped' => 'array', 'figures_checked' => 'integer', 'input_tokens' => 'integer', 'output_tokens' => 'integer'];
    }
}
