<?php

namespace App\Listeners;

use App\Events\AuditLogCreated;
use App\Services\AuditAlertService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class CheckAuditAlerts implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private readonly AuditAlertService $alertService
    ) {
    }

    public function handle(AuditLogCreated $event): void
    {
        $this->alertService->checkAlerts($event->auditLog);
    }
}
