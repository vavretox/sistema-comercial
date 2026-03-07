<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ResolvesActorId;
use Tests\TestCase;

class ResolvesActorIdTest extends TestCase
{
    public function test_actor_id_falla_si_no_hay_usuario_autenticado(): void
    {
        $resolver = new class
        {
            use ResolvesActorId;

            public function actorIdPublic(): int
            {
                return $this->actorId();
            }
        };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No hay un usuario autenticado');

        $resolver->actorIdPublic();
    }

    public function test_actor_id_or_null_devuelve_null_si_no_hay_usuario_autenticado(): void
    {
        $resolver = new class
        {
            use ResolvesActorId;

            public function actorIdOrNullPublic(): ?int
            {
                return $this->actorIdOrNull();
            }
        };

        $this->assertNull($resolver->actorIdOrNullPublic());
    }

    public function test_actor_id_y_actor_id_or_null_devuelven_el_usuario_autenticado(): void
    {
        $user = new User([
            'id' => 123,
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'password' => 'secret',
        ]);
        $user->exists = true;

        $this->actingAs($user);

        $resolver = new class
        {
            use ResolvesActorId;

            public function actorIdPublic(): int
            {
                return $this->actorId();
            }

            public function actorIdOrNullPublic(): ?int
            {
                return $this->actorIdOrNull();
            }
        };

        $this->assertSame(123, $resolver->actorIdPublic());
        $this->assertSame(123, $resolver->actorIdOrNullPublic());
    }
}
