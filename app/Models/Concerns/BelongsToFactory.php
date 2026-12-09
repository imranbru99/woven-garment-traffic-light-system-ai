<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use App\Models\Factory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToFactory
{
    public static function bootBelongsToFactory(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->factory_id) && Auth::check()) {
                $user = Auth::user();
                if ($user && ! empty($user->factory_id)) {
                    $model->factory_id = $user->factory_id;
                }
            }
        });

        static::addGlobalScope('factory_isolation', function (Builder $builder): void {
            if (! Auth::hasUser()) {
                return;
            }

            $user = Auth::user();
            if (! $user) {
                return;
            }

            if (method_exists($user, 'hasRole') && $user->hasRole(UserRole::SuperAdmin->value)) {
                return;
            }

            if (! empty($user->factory_id)) {
                $builder->where($builder->getModel()->getTable().'.factory_id', $user->factory_id);
            }
        });
    }

    public function garmentFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function scopeForFactory(Builder $query, int $factoryId): Builder
    {
        return $query->withoutGlobalScope('factory_isolation')
            ->where($this->getTable().'.factory_id', $factoryId);
    }
}
