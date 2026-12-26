<?php

namespace App\Modules\Usuarios\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Crea el usuario y su perfil de comprador. */
final class CrearCuentaComprador
{
    public function __construct(private readonly GuardarPerfilComprador $guardarPerfilComprador) {}

    public function crearCuenta(array $datosRegistro): User
    {
        return DB::transaction(function () use ($datosRegistro): User {
            $usuario = User::query()->create([
                'name' => mb_substr($datosRegistro['first_names'].' '.$datosRegistro['last_names'], 0, 255),
                'email' => $datosRegistro['email'],
                'password' => $datosRegistro['password'], // User casts this to a password hash.
            ]);
            $this->guardarPerfilComprador->guardarPerfil((int) $usuario->id, array_merge($datosRegistro, ['contact_email' => $datosRegistro['email']]));

            return $usuario;
        });
    }
}
