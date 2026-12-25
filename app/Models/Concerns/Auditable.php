<?php

namespace App\Models\Concerns;

use App\Support\Auditing\AuditActionContext;
use App\Support\Auditing\AuditLogger;
use Illuminate\Support\Str;
use OwenIt\Auditing\Auditable as PackageAuditable;

trait Auditable
{
    use PackageAuditable {
        preloadResolverData as packagePreloadResolverData;
    }

    /**
     * Resolver data is read at event time, so the package preload pass is not needed.
     */
    public function preloadResolverData()
    {
        if (config('audit.queue.enable', false)) {
            return $this->packagePreloadResolverData();
        }

        return $this;
    }

    /**
     * Add module, invoice number and user snapshot to every package audit row.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function transformAudit(array $data): array
    {
        $data['module'] = $this->auditModule();
        $data['invoice_number'] = $this->auditInvoiceNumber();

        $user = AuditLogger::resolveUser();
        if ($user) {
            $data['user_id'] = $user->getAuthIdentifier();
            $data['user_type'] = $user->getMorphClass();
            $data['user_name'] = $user->name;
            $data['user_email'] = $user->email;
        } elseif (AuditActionContext::actorName()) {
            $data['user_id'] = AuditActionContext::actorId();
            $data['user_type'] = AuditActionContext::actorType();
            $data['user_name'] = AuditActionContext::actorName();
            $data['user_email'] = AuditActionContext::actorEmail();
        }

        if (AuditActionContext::currentId() !== null) {
            $data['audit_action_id'] = AuditActionContext::currentId();
        }

        return $data;
    }

    /**
     * Module name shown on the Audit Log page. Override in the model when needed.
     */
    public function auditModule(): string
    {
        return Str::snake(class_basename($this));
    }

    /**
     * Related invoice number for filtering. Override in models that have one.
     */
    public function auditInvoiceNumber(): ?string
    {
        foreach (['invoice_number', 'pharmacy_inv_no', 'supplier_invoice_no', 'name'] as $attribute) {
            $value = $this->attributes[$attribute] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}
