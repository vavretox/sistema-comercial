<?php

namespace App\Support;

trait ResolvesActorId
{
    protected function actorIdOrNull(): ?int
    {
        $userId = auth()->id();

        return $userId === null ? null : (int) $userId;
    }

    protected function actorId(): int
    {
        $userId = $this->actorIdOrNull();

        if ($userId === null) {
            throw new \RuntimeException('No hay un usuario autenticado para ejecutar esta operacion.');
        }

        return $userId;
    }
}
