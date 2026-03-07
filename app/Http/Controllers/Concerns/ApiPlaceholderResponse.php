<?php

namespace App\Http\Controllers\Concerns;

trait ApiPlaceholderResponse
{
    protected function ok(string $message, array $data = []): array
    {
        return ['ok' => true, 'message' => $message, 'data' => $data];
    }
}
