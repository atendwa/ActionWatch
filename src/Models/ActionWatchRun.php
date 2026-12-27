<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;
use Override;

/**
 * @property int $id
 * @property string $name
 * @property int $duration
 * @property int $queries
 * @property int $memory
 * @property bool $is_failed
 * @property bool $is_over_limit
 * @property ?string $user_id
 * @property CarbonImmutable $created_at
 */
final class ActionWatchRun extends Model
{
    use MassPrunable;

    public const null UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        $model = config('auth.providers.users.model');

        return $this->belongsTo(is_string($model) && is_subclass_of($model, Model::class) ? $model : User::class);
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(config()->integer('action-watch.retention_days')));
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'is_over_limit' => 'boolean',
            'is_failed' => 'boolean',
            'duration' => 'integer',
            'queries' => 'integer',
            'memory' => 'integer',
        ];
    }
}
