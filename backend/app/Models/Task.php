<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title', 'description', 'due_date', 'priority', 'status',
    'category_id', 'assignee_id',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** Champs triables via ?sort= (préfixe "-" = ordre décroissant). */
    public const SORTABLE = ['title', 'due_date', 'priority', 'status', 'created_at', 'updated_at'];

    protected $attributes = [
        'priority' => 'normal',
        'status' => 'todo',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function isCreatedBy(User $user): bool
    {
        return $this->creator_id === $user->id;
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignee_id === $user->id;
    }

    /**
     * Tâches que l'utilisateur a le droit de voir : toutes pour un admin,
     * celles qu'il a créées ou qui lui sont assignées pour un membre.
     * Même règle que TaskPolicy::view().
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('creator_id', $user->id)
            ->orWhere('assignee_id', $user->id));
    }

    /**
     * Filtres et tri de la liste (paramètres déjà validés par IndexTaskRequest).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters, User $user): Builder
    {
        $query
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $q, $priority) => $q->where('priority', $priority))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['assignee_id'] ?? null, fn (Builder $q, $id) => $q->where(
                'assignee_id', $id === 'me' ? $user->id : $id,
            ))
            ->when($filters['search'] ?? null, fn (Builder $q, $search) => $q->where(
                'title', 'like', '%'.addcslashes($search, '%_\\').'%',
            ));

        $sort = $filters['sort'] ?? '-created_at';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if ($column === 'priority') {
            $cases = collect(TaskPriority::cases())
                ->map(fn (TaskPriority $p) => "WHEN '{$p->value}' THEN {$p->rank()}")
                ->implode(' ');
            $query->orderByRaw("CASE priority {$cases} END {$direction}");
        } else {
            $query->orderBy($column, $direction);
        }

        // Tri secondaire stable pour une pagination déterministe.
        return $query->orderBy('id', $direction);
    }
}
