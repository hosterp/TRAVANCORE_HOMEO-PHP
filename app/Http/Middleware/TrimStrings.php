<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\ParameterBag;

class TrimStrings extends Middleware
{
    /**
     * Customer names are kept exactly as typed (including trailing spaces);
     * all other fields are trimmed as before. All-space names are rejected
     * by controller validation.
     */
    public function handle($request, Closure $next)
    {
        foreach (static::$skipCallbacks as $callback) {
            if ($callback($request)) {
                return $next($request);
            }
        }

        if (! $this->shouldPreserveCustomerName($request)) {
            return parent::handle($request, $next);
        }

        $this->cleanPreservingCustomerName($request);

        return $next($request);
    }

    private function shouldPreserveCustomerName(Request $request): bool
    {
        return $request->is('masters/customers', 'masters/customers/*');
    }

    private function cleanPreservingCustomerName(Request $request): void
    {
        $cleanBag = function (ParameterBag $bag): void {
            $bag->replace($this->cleanArrayPreservingName($bag->all()));
        };

        $cleanBag($request->query);

        if ($request->isJson()) {
            $cleanBag($request->json());
        } elseif ($request->request !== $request->query) {
            $cleanBag($request->request);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function cleanArrayPreservingName(array $data, string $keyPrefix = ''): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->cleanArrayPreservingName($value, $keyPrefix.$key.'.');

                continue;
            }

            $fullKey = $keyPrefix.$key;

            if ($fullKey === 'name') {
                continue;
            }

            $data[$key] = $this->transform($fullKey, $value);
        }

        return $data;
    }
}
