<?php

namespace App\Traits;

use App\Models\ActivityLog;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            $label = $model->title ?? $model->name ?? ('#' . $model->getKey());
            ActivityLog::record(
                'created',
                class_basename($model) . " criado: {$label}",
                $model
            );
        });

        static::updated(function ($model) {
            $changes = collect($model->getChanges())
                ->except(['updated_at', 'views_count', 'watch_seconds', 'remember_token', 'password'])
                ->toArray();

            if (empty($changes)) {
                return;
            }

            $label = $model->title ?? $model->name ?? ('#' . $model->getKey());
            ActivityLog::record(
                'updated',
                class_basename($model) . " atualizado: {$label}",
                $model,
                ['alteracoes' => $changes]
            );
        });

        static::deleted(function ($model) {
            $label = $model->title ?? $model->name ?? ('#' . $model->getKey());
            ActivityLog::record(
                'deleted',
                class_basename($model) . " excluído: {$label}",
                $model
            );
        });
    }
}