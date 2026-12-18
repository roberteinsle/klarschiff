<?php

namespace App\Observers;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class ActivityObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public function created(Model $model): void
    {
        $this->logger->log('created', $model);
    }

    public function updated(Model $model): void
    {
        $this->logger->log('updated', $model);
    }

    public function deleted(Model $model): void
    {
        $this->logger->log('deleted', $model);
    }
}
