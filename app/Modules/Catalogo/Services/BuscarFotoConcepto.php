<?php

namespace App\Modules\Catalogo\Services;

/** Elige la foto que corresponde al nombre de un concepto. */
final class BuscarFotoConcepto
{
    private const RULES = [
        ['/^derecho de matricula (?:de )?doctorado$/u', 'matricula-doctorado.webp'],
        ['/^derecho de matricula (?:de )?maestria$/u', 'matricula-maestria.webp'],
        ['/^pension de ensenanza mensual (?:de )?doctorado$/u', 'pension-mensual-doctorado.webp'],
        ['/^pension de ensenanza mensual (?:de )?maestria$/u', 'pension-mensual-maestria.webp'],
        ['/^recargo por matricula extemporane[ao] (?:de )?doctorado$/u', 'recargo-matricula-doctorado.webp'],
        ['/^recargo por matricula extemporane[ao] (?:de )?maestria$/u', 'recargo-matricula-maestria.webp'],
        ['/^convalidacion de asignatura(?:\s*\(por asignatura\))?$/u', 'convalidacion-asignatura.webp'],
        ['/^traslado externo de posgrado$/u', 'traslado-externo-posgrado.webp'],
        ['/^traslado interno de posgrado$/u', 'traslado-interno-posgrado.webp'],
        ['/^certificado de estudios (?:de )?doctorado$/u', 'certificado-estudios-doctorado.webp'],
        ['/^certificado de estudios (?:de )?maestria$/u', 'certificado-estudios-maestria.webp'],
        ['/^constancia de egresado de posgrado$/u', 'constancia-egresado-posgrado.webp'],
        ['/^constancia de estudios de posgrado$/u', 'constancia-estudios-posgrado.webp'],
        ['/^constancia de ingreso de posgrado$/u', 'constancia-ingreso-posgrado.webp'],
        ['/^constancia de no adeudo de la escuela de posgrado$/u', 'constancia-no-adeudo-posgrado.webp'],
        ['/^constancia de similitud de posgrado(?:\s*\(turnitin\))?$/u', 'constancia-similitud-posgrado.webp'],
        ['/^inscripcion de proyecto de tesis para maestria o doctorado$/u', 'inscripcion-proyecto-tesis.webp'],
        ['/^nombramiento de jurado para maestria o doctorado$/u', 'nombramiento-jurado.webp'],
        ['/^otorgamiento de grado academico de doctor$/u', 'grado-academico-doctor.webp'],
        ['/^otorgamiento de grado academico de maestro$/u', 'grado-academico-maestro.webp'],
        ['/^carne de biblioteca de posgrado$/u', 'carne-biblioteca-posgrado.webp'],
        ['/^derecho de tramite administrativo$/u', 'derecho-tramite-administrativo.webp'],
        ['/^derecho de inscripcion al examen de admision de posgrado$/u', 'inscripcion-examen-admision-posgrado.webp'],
        ['/^prospecto de admision de posgrado$/u', 'prospecto-admision-posgrado.webp'],
    ];

    public static function buscarUrlFoto(string $nombreConcepto): ?string
    {
        $nombreSinTildes = preg_replace('/\p{Mn}/u', '', \Normalizer::normalize($nombreConcepto, \Normalizer::FORM_D) ?: $nombreConcepto);
        $nombreSinTildes = trim(preg_replace('/\s+/u', ' ', mb_strtolower($nombreSinTildes)));

        foreach (self::RULES as [$patron, $archivoFoto]) {
            if (preg_match($patron, $nombreSinTildes) === 1) {
                return asset('assets/catalogo/fotografias/'.$archivoFoto);
            }
        }

        return null;
    }
}
