<?php

namespace App\Modules\Usuarios\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Crea el usuario y su perfil de comprador. */
final class CrearCuentaComprador
{
    public function __construct(private readonly GuardarPerfilComprador $profiles) {}

    public function crearCuenta(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => mb_substr($data['first_names'].' '.$data['last_names'], 0, 255),
                'email' => $data['email'],
                'password' => $data['password'], // User casts this to a password hash.
            ]);
            $this->profiles->guardarPerfil((int) $user->id, array_merge($data, ['contact_email' => $data['email']]));

            return $user;
        });
    }
}
