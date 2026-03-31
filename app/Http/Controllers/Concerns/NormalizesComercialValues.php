<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Str;

trait NormalizesComercialValues
{
    protected function nullOrUpper(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized === '' ? null : Str::upper($normalized);
    }

    protected function nullOrLower(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized === '' ? null : Str::lower($normalized);
    }
}
