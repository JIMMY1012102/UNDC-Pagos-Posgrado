<?php

namespace App\Modules\Usuarios\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as GoogleUser;
use RuntimeException;

/** Busca la cuenta que corresponde a Google o la crea si es nueva. */
final class BuscarOCrearCuentaGoogle
{
    public function buscarOCrearCuenta(GoogleUser $cuentaGoogle): User
    {
        $idGoogle = $cuentaGoogle->getId();
        $correo = $cuentaGoogle->getEmail();
        $correoVerificado = $cuentaGoogle->user['verified_email'] ?? $cuentaGoogle->user['email_verified'] ?? false;

        if (! is_string($idGoogle) || $idGoogle === '' ||
            ! is_string($correo) || ! filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            $correoVerificado !== true) {
            throw new RuntimeException('GOOGLE_IDENTITY_UNVERIFIED');
        }

        return DB::transaction(function () use ($idGoogle, $correo, $cuentaGoogle): User {
            $identidadGuardada = DB::table('tienda_identidades_oauth')
                ->where('proveedor', 'google')
                ->where('provider_subject', $idGoogle)
                ->lockForUpdate()
                ->first();

            if ($identidadGuardada !== null) {
                $usuario = User::query()->find($identidadGuardada->usuario_id);

                if ($usuario === null || strcasecmp($usuario->email, $correo) !== 0) {
                    throw new RuntimeException('GOOGLE_IDENTITY_CONFLICT');
                }

                return $usuario;
            }

            // Never link a new Google subject to an existing account by email
            // alone. Account linking requires its own authenticated workflow.
            if (User::query()->where('email', $correo)->exists()) {
                throw new RuntimeException('GOOGLE_EMAIL_ALREADY_REGISTERED');
            }

            $usuario = User::query()->create([
                'name' => (string) ($cuentaGoogle->getName() ?: $correo),
                'email' => $correo,
                'password' => Str::random(64),
            ]);

            DB::table('tienda_identidades_oauth')->insert([
                'usuario_id' => $usuario->id,
                'proveedor' => 'google',
                'provider_subject' => $idGoogle,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // No roles/permissions are granted at registration.
            // Google does not verify DNI, student enrollment or office access.
            return $usuario;
        });
    }
}
