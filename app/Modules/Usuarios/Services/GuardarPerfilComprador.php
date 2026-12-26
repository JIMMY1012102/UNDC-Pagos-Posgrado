<?php

namespace App\Modules\Usuarios\Services;

use App\Modules\Usuarios\Validation\ReglasPerfilComprador;
use Illuminate\Support\Facades\DB;

/** Guarda y lee el perfil, y dice si está completo o listo para pagar. */
final class GuardarPerfilComprador
{
    /** @return array<string,mixed>|null */
    public function buscarPerfil(int $idUsuario): ?array
    {
        $perfil = DB::table('tienda_perfiles_compradores')
            ->where('usuario_id', $idUsuario)
            ->first([
                'id', 'usuario_id as user_id', 'nombres as first_names', 'apellidos as last_names',
                'tipo_documento as document_type', 'numero_documento as document_number',
                'telefono as phone', 'correo_contacto as contact_email',
                'direccion_linea_1 as line_1', 'direccion_linea_2 as line_2',
                'ciudad as city', 'region as state', 'pais as country',
                'codigo_pais_telefono as phone_country_code',
            ]);

        return $perfil === null ? null : $this->armarDatosDelPerfil($perfil);
    }

    public function tienePerfilCompleto(int $idUsuario): bool
    {
        $perfil = $this->buscarPerfil($idUsuario);

        return $perfil !== null
            && collect(['first_names', 'last_names', 'document_type', 'document_number'])
                ->every(static fn (string $campo): bool => filled($perfil[$campo] ?? null));
    }

    public function tieneDatosParaPagar(int $idUsuario): bool
    {
        $perfil = $this->buscarPerfil($idUsuario);

        return $perfil !== null
            && collect(['line_1', 'city', 'state', 'country', 'phone_country_code', 'phone'])
                ->every(static fn (string $campo): bool => filled($perfil[$campo] ?? null))
            && preg_match('/^[0-9]{7,15}$/D', (string) $perfil['phone']) === 1
            && preg_match('/^\+[1-9][0-9]{0,3}$/D', (string) $perfil['phone_country_code']) === 1
            && ReglasPerfilComprador::esPaisValido((string) $perfil['country']);
    }

    /** @param array<string,string|null> $datosPerfil @return array<string,mixed> */
    public function guardarPerfil(int $idUsuario, array $datosPerfil): array
    {
        return DB::transaction(function () use ($idUsuario, $datosPerfil): array {
            $perfil = DB::table('tienda_perfiles_compradores')
                ->where('usuario_id', $idUsuario)->lockForUpdate()->first();

            $columnasPorCampo = [
                'first_names' => 'nombres',
                'last_names' => 'apellidos',
                'document_type' => 'tipo_documento',
                'document_number' => 'numero_documento',
                'phone' => 'telefono',
                'contact_email' => 'correo_contacto',
                'line_1' => 'direccion_linea_1',
                'line_2' => 'direccion_linea_2',
                'city' => 'ciudad',
                'state' => 'region',
                'country' => 'pais',
                'phone_country_code' => 'codigo_pais_telefono',
            ];
            $datosPorColumna = [];
            foreach ($columnasPorCampo as $campo => $columna) {
                if (array_key_exists($campo, $datosPerfil)) {
                    $datosPorColumna[$columna] = $datosPerfil[$campo];
                }
            }

            if ($perfil === null) {
                DB::table('tienda_perfiles_compradores')->insert(array_merge($datosPorColumna, [
                    'usuario_id' => $idUsuario, 'created_at' => now(), 'updated_at' => now(),
                ]));
            } else {
                DB::table('tienda_perfiles_compradores')->where('id', $perfil->id)
                    ->update(array_merge($datosPorColumna, ['updated_at' => now()]));
            }

            return $this->buscarPerfil($idUsuario);
        });
    }

    /** @return array<string,mixed> */
    private function armarDatosDelPerfil(object $perfil): array
    {
        return [
            'first_names' => $perfil->first_names,
            'last_names' => $perfil->last_names,
            'document_type' => $perfil->document_type,
            'document_number' => $perfil->document_number,
            'phone' => $perfil->phone,
            'contact_email' => $perfil->contact_email,
            'line_1' => $perfil->line_1,
            'line_2' => $perfil->line_2,
            'city' => $perfil->city,
            'state' => $perfil->state,
            'country' => $perfil->country,
            'phone_country_code' => $perfil->phone_country_code,
            'identity_verified' => false,
            'student_status_verified' => false,
        ];
    }
}
