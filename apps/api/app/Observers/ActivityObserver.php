<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\Enquiry;
use App\Models\Fixture;
use App\Models\GalleryPhoto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Writes a line of history for every change made by a signed-in person.
 * Seeders, migrations and the console run with nobody signed in, so they are
 * not logged. A failure to log never blocks the save itself.
 */
class ActivityObserver
{
    /** Never recorded: secrets and bookkeeping. */
    private const IGNORED = ['password', 'remember_token', 'updated_at', 'created_at', 'updated_by'];

    public function created(Model $model): void
    {
        $this->log($model, 'created');
    }

    public function updated(Model $model): void
    {
        $fields = array_values(array_diff(array_keys($model->getChanges()), self::IGNORED));
        if ($fields !== []) {
            $this->log($model, 'updated', $fields);
        }
    }

    public function deleted(Model $model): void
    {
        $this->log($model, 'deleted');
    }

    private function log(Model $model, string $action, ?array $fields = null): void
    {
        if (! auth()->check()) {
            return;
        }

        try {
            Activity::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => class_basename($model),
                'subject_id' => $model->getKey(),
                'subject_label' => mb_substr(self::label($model), 0, 190),
                'fields' => $fields,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Activity log write failed', ['error' => $e->getMessage()]);
        }
    }

    private static function label(Model $model): string
    {
        return match (true) {
            $model instanceof Fixture => "vs {$model->opponent}",
            $model instanceof GalleryPhoto => (string) $model->album?->title,
            default => (string) ($model->getAttribute('title') ?? $model->getAttribute('name') ?? $model->getAttribute('key') ?? "#{$model->getKey()}"),
        };
    }

    /** @return array<int, class-string<Model>> */
    public static function observedModels(): array
    {
        return [...RevalidateObserver::observedModels(), User::class, Role::class, Enquiry::class];
    }
}
