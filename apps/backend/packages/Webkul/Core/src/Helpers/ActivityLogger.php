<?php

namespace Webkul\Core\Helpers;

use Webkul\Core\Models\ActivityLogProxy;

class ActivityLogger
{
    public function log(string $logType, $causer, $subject = null, ?string $description = null, ?array $properties = null)
    {
        $data = [
            'log_type' => $logType,
            'description' => $description,
            'properties' => $properties,
        ];

        if ($causer) {
            $data['causer_type'] = get_class($causer);
            $data['causer_id'] = $causer->getKey();
        }

        if ($subject) {
            $data['subject_type'] = get_class($subject);
            $data['subject_id'] = $subject->getKey();
        }

        return ActivityLogProxy::modelClass()::create($data);
    }

    public function logByModel(string $logType, $causer, $subject = null, ?string $description = null, ?array $properties = null)
    {
        return $this->log($logType, $causer, $subject, $description, $properties);
    }
}
