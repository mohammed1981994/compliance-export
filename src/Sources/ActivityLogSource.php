<?php

namespace Mohammed94\ComplianceExport\Sources;

use Mohammed94\ComplianceExport\Contracts\Source;

/**
 * Reads from spatie/laravel-activitylog if it is installed. The subject is
 * expected as "Type:id" (e.g. "App\\Models\\User:123"); records are matched
 * on causer_id or subject_id. No hard dependency — returns [] when absent.
 */
class ActivityLogSource implements Source
{
    public function records(string $subject, ?string $regulation = null): array
    {
        /** @var class-string|string $model */
        $model = 'Spatie\\Activitylog\\Models\\Activity';

        if (! class_exists($model)) {
            return [];
        }

        [, $id] = array_pad(explode(':', $subject, 2), 2, null);

        $query = $model::query();
        if ($id !== null) {
            $query->where(function ($q) use ($id) {
                $q->where('causer_id', $id)->orWhere('subject_id', $id);
            });
        }

        return $query->get()->map(function ($activity) {
            $properties = $activity->properties ?? [];
            if (is_object($properties) && method_exists($properties, 'toArray')) {
                $properties = $properties->toArray();
            }

            return [
                'timestamp'    => (string) ($activity->created_at ?? ''),
                'log_name'     => $activity->log_name ?? null,
                'description'  => $activity->description ?? null,
                'event'        => $activity->event ?? null,
                'causer_type'  => $activity->causer_type ?? null,
                'causer_id'    => $activity->causer_id ?? null,
                'subject_type' => $activity->subject_type ?? null,
                'subject_id'   => $activity->subject_id ?? null,
                'properties'   => (array) $properties,
            ];
        })->all();
    }
}
