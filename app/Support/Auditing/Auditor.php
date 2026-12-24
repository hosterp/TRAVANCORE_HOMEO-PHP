<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use Illuminate\Support\Facades\Config;
use OwenIt\Auditing\Auditor as BaseAuditor;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Events\Audited;

class Auditor extends BaseAuditor
{
    /**
     * Run the audit once and either buffer it for the queue job or write it inline.
     *
     * The package calls toAudit() up to three times per event. Building the data
     * once cuts the request cost for bills with many lines.
     */
    public function execute(Auditable $model): void
    {
        if (! $model->readyForAuditing()) {
            return;
        }

        $driver = $this->auditDriver($model);

        if (! $this->fireAuditingEvent($model, $driver)) {
            return;
        }

        $data = $model->toAudit();

        $allowEmpty = Config::get('audit.empty_values');
        $explicitAllowEmpty = in_array($model->getAuditEvent(), Config::get('audit.allowed_empty_values', []));

        if (! $allowEmpty && ! $explicitAllowEmpty && empty($data['new_values']) && empty($data['old_values'])) {
            return;
        }

        if (config('audit.queue.defer', false)) {
            AuditQueue::push($data);

            return;
        }

        $audit = Audit::query()->create($data);
        $driver->prune($model);

        $this->container->make('events')->dispatch(new Audited($model, $driver, $audit));
    }
}
