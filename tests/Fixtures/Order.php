<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures;

use Bjuppa\EloquentStateMachine\Eloquent\HasState;
use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateMachineModel;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Created;
use Illuminate\Database\Eloquent\Model;

/**
 * @property ?string $state Class basename of the current simple state
 * @property bool $approved Guard condition for starting processing
 * @property int $progress
 * @property int $notes
 */
class Order extends Model implements StateMachineModel
{
    use HasState;

    public $timestamps = false;

    protected $guarded = [];

    protected $attributes = [
        'approved' => false,
        'progress' => 0,
        'notes' => 0,
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'approved' => 'boolean',
        'progress' => 'integer',
        'notes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(fn (Order $order) => Created::dispatchOrFail($order));
    }

    public function getState(): SimpleState
    {
        if (! $this->exists) {
            return $this->makeState(FinalState::class);
        }

        return $this->makeState(match ($this->state) {
            'Pending' => States\Pending::class,
            'Working' => States\Working::class,
            'Paused' => States\Paused::class,
            'Completed' => States\Completed::class,
            'Cancelled' => States\Cancelled::class,
        });
    }
}
