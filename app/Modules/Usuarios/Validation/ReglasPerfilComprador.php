<?php

namespace App\Modules\Usuarios\Validation;

use Illuminate\Validation\Rule;

/** Limpia y valida los datos del perfil del comprador. */
final class ReglasPerfilComprador
{
    private const ISO_COUNTRIES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    public static function limpiarDatosDelPerfil(array $datosPerfil): array
    {
        foreach (['first_names', 'last_names', 'document_type', 'document_number', 'phone', 'contact_email', 'line_1', 'line_2', 'city', 'state', 'country', 'phone_country_code'] as $campo) {
            if (isset($datosPerfil[$campo]) && is_string($datosPerfil[$campo])) {
                $datosPerfil[$campo] = trim($datosPerfil[$campo]);
                if (in_array($campo, ['document_type', 'document_number', 'country'], true)) {
                    $datosPerfil[$campo] = strtoupper($datosPerfil[$campo]);
                }
            }
        }

        if (isset($datosPerfil['phone']) && is_string($datosPerfil['phone'])) {
            $datosPerfil['phone'] = str_replace([' ', '-', '.', '(', ')'], '', $datosPerfil['phone']);
            $codigoPaisTelefono = $datosPerfil['phone_country_code'] ?? null;

            if (str_starts_with($datosPerfil['phone'], '+')
                && is_string($codigoPaisTelefono)
                && preg_match('/^\\+[1-9][0-9]{0,3}$/D', $codigoPaisTelefono) === 1
                && str_starts_with($datosPerfil['phone'], $codigoPaisTelefono)) {
                $datosPerfil['phone'] = substr($datosPerfil['phone'], strlen($codigoPaisTelefono));
            }
        }

        return $datosPerfil;
    }

    public static function esPaisValido(string $codigoPais): bool
    {
        return in_array(strtoupper(trim($codigoPais)), explode(' ', self::ISO_COUNTRIES), true);
    }

    public static function mensajesDeError(): array
    {
        return [
            'phone.regex' => 'El teléfono debe tener solo números (7 a 15 dígitos), sin el código de país. El código va en el campo «Código de país».',
            'phone_country_code.regex' => 'El código de país debe tener el formato +51.',
            'phone_country_code.max' => 'El código de país debe tener el formato +51.',
        ];
    }

    /** Reglas del perfil más campos propios de cada punto de entrada. */
    public static function reglasConCamposExtra(array $datosPerfil, array $reglasExtra = []): array
    {
        return array_merge(self::reglasDelPerfil($datosPerfil), $reglasExtra);
    }

    public static function reglasDelPerfil(array $datosPerfil): array
    {
        $formatoDocumento = ($datosPerfil['document_type'] ?? null) === 'DNI'
            ? '/^[0-9]{8}$/D'
            : '/^[A-Z0-9]{6,20}$/D';

        return [
            'first_names' => ['required', 'string', 'max:160'],
            'last_names' => ['required', 'string', 'max:160'],
            'document_type' => ['required', 'string', Rule::in(['DNI', 'CE', 'PASAPORTE'])],
            'document_number' => ['required', 'string', 'regex:'.$formatoDocumento],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/D'],
            'phone_country_code' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{0,3}$/D', 'max:5'],
            'line_1' => ['nullable', 'string', 'max:255'],
            'line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2', static function ($attribute, $value, $fail): void {
                if (! self::esPaisValido((string) $value)) {
                    $fail(__('validation.in', ['attribute' => $attribute]));
                }
            }],
        ];
    }
}
