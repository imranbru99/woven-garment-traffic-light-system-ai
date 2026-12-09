<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'factory_id',
        'name',
        'email',
        'phone',
        'password',
        'locale',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function garmentFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(UserScope::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin->value);
    }

    public function canAccessFactory(int $factoryId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (int) $this->factory_id === $factoryId;
    }

    public function canAccessLine(Line $line): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ((int) $this->factory_id !== (int) $line->factory_id) {
            return false;
        }

        if ($this->hasAnyRole([
            UserRole::FactoryAdmin->value,
            UserRole::QualityManager->value,
            UserRole::ProductionManager->value,
            UserRole::Maintenance->value,
            UserRole::Viewer->value,
        ])) {
            return true;
        }

        $scopes = $this->scopes;
        if ($scopes->isEmpty()) {
            return true;
        }

        return $scopes->contains(function (UserScope $scope) use ($line): bool {
            if ($scope->line_id !== null) {
                return (int) $scope->line_id === (int) $line->id;
            }
            if ($scope->floor_id !== null) {
                return (int) $scope->floor_id === (int) $line->floor_id;
            }
            if ($scope->unit_id !== null) {
                return (int) $scope->unit_id === (int) $line->floor?->unit_id;
            }

            return (int) $scope->factory_id === (int) $line->factory_id;
        });
    }

    /**
     * @return list<int>|null null means all lines in the user's factory
     */
    public function scopedLineIds(): ?array
    {
        if ($this->isSuperAdmin() || $this->hasAnyRole([
            UserRole::FactoryAdmin->value,
            UserRole::QualityManager->value,
            UserRole::ProductionManager->value,
            UserRole::Maintenance->value,
            UserRole::Viewer->value,
        ])) {
            return null;
        }

        $scopes = $this->scopes;
        if ($scopes->isEmpty()) {
            return null;
        }

        $lineIds = $scopes->whereNotNull('line_id')->pluck('line_id')->map(fn ($id) => (int) $id)->all();
        $floorIds = $scopes->whereNull('line_id')->whereNotNull('floor_id')->pluck('floor_id')->all();

        if (! empty($floorIds)) {
            $floorLines = Line::withoutGlobalScopes()
                ->where('factory_id', $this->factory_id)
                ->whereIn('floor_id', $floorIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $lineIds = array_values(array_unique([...$lineIds, ...$floorLines]));
        }

        return $lineIds;
    }
}
