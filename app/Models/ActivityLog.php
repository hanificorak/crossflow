<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;

/** Append-only activity log: rows can be added, never changed or deleted. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** action => label (translated when shown) */
    public const ACTIONS = [
        'login' => 'Sign in (log)',
        'login_failed' => 'Failed sign in',
        'logout' => 'Sign out (log)',
        'created' => 'Added',
        'updated' => 'Edited',
        'deleted' => 'Deleted',
        'delete_denied' => 'Wrong delete password',
        'paid' => 'Installment paid',
        'unpaid' => 'Payment undone',
        'stock' => 'Stock change',
    ];

    private const ICONS = [
        'login' => 'login',
        'login_failed' => 'alert',
        'logout' => 'logout',
        'created' => 'plus',
        'updated' => 'edit',
        'deleted' => 'trash',
        'delete_denied' => 'lock',
        'paid' => 'check',
        'unpaid' => 'undo',
        'stock' => 'sofa',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity logs cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Activity logs cannot be deleted.'));
    }

    /**
     * The administrator's sign-ins and sign-outs are not logged, and older ones are hidden.
     * Rows that reveal the administrator account (its e-mail address) are shown to the administrator only.
     */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        $admins = User::where('role', Role::Admin);

        $query->whereNot(fn (Builder $q) => $q
            ->whereIn('action', ['login', 'logout'])
            ->whereIn('user_id', (clone $admins)->select('id')));

        if (! $viewer->isAdmin()) {
            $query
                ->whereNot(fn (Builder $q) => $q
                    ->whereNotNull('subject_type') // so that NULL comparisons do not drop rows without a subject
                    ->where('subject_type', User::class)
                    ->whereIn('subject_id', (clone $admins)->select('id')))
                ->whereNot(fn (Builder $q) => $q
                    ->where('action', 'login_failed')
                    ->whereIn('description', (clone $admins)->select('email')));
        }
    }

    public static function recordSession(string $action, User $user): void
    {
        if (! $user->isAdmin()) {
            self::record($action, $user->email);
        }
    }

    public function icon(): string
    {
        return self::ICONS[$this->action] ?? 'logs';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public static function record(string $action, string $description, ?Model $subject = null, array $changes = []): void
    {
        $user = Auth::user();

        static::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 250, ''),
            'changes' => $changes ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
        ]);
    }

    public function actionLabel(): string
    {
        return isset(self::ACTIONS[$this->action]) ? __(self::ACTIONS[$this->action]) : $this->action;
    }
}
