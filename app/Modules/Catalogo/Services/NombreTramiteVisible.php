<?php

namespace App\Modules\Catalogo\Services;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Nombre del trámite tal como lo ve el comprador
 * Archivo: NombreTramiteVisible.php
 * ──────────────────────────────────────────────────────────────────────
 * SISPAGOS guarda los nombres en MAYÚSCULAS y a veces sin tilde
 * («CERTIFICADO DE ESTUDIOS MAESTRIA»). Aquí se convierten a escritura normal
 * («Certificado de estudios Maestría») solo para mostrarlos.
 * La tabla tm_conceptos no se modifica: es de SISPAGOS.
 */
final class NombreTramiteVisible
{
    /** Palabras que necesitan tilde o mayúscula propia (clave en minúsculas, sin cambiar). */
    private const CORRECCIONES = [
        'tramite' => 'trámite',
        'maestria' => 'maestría',
        'matricula' => 'matrícula',
        'extemporanea' => 'extemporánea',
        'extemporaneo' => 'extemporánea', // en SISPAGOS dice «MATRICULA EXTEMPORANEO»: concuerda con «matrícula»
        'turnitin' => 'Turnitin',
        'undc' => 'UNDC',
    ];

    public static function desde(?string $nombre): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) $nombre) ?? '');
        if ($texto === '') {
            return '';
        }

        // Si ya viene en escritura normal (tiene minúsculas), se respeta tal cual.
        if (! self::casiTodoMayusculas($texto)) {
            return $texto;
        }

        $palabras = preg_split('/(\s+|\(|\))/u', mb_strtolower($texto, 'UTF-8'), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $palabras = array_map(fn (string $palabra): string => self::CORRECCIONES[$palabra] ?? $palabra, $palabras);
        $resultado = str_replace('escuela de posgrado', 'Escuela de Posgrado', implode('', $palabras));
        $resultado = self::unirGradoAlFinal($resultado);

        return mb_strtoupper(mb_substr($resultado, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($resultado, 1, null, 'UTF-8');
    }

    /**
     * SISPAGOS abrevia «CERTIFICADO DE ESTUDIOS MAESTRIA». Si «maestría» o «doctorado» van al final
     * pegados a otra palabra, se agrega «de»: «Certificado de estudios de maestría».
     * Si ya hay una palabra que une («para maestría o doctorado»), no se toca.
     */
    private static function unirGradoAlFinal(string $texto): string
    {
        $palabras = explode(' ', $texto);
        $total = count($palabras);
        if ($total < 2 || ! in_array($palabras[$total - 1], ['maestría', 'doctorado'], true)) {
            return $texto;
        }
        if (in_array($palabras[$total - 2], ['de', 'del', 'para', 'o', 'y', 'en', 'a', 'por', 'la', 'el'], true)) {
            return $texto;
        }
        array_splice($palabras, $total - 1, 0, 'de');

        return implode(' ', $palabras);
    }

    /** «CONVALIDACIÓN DE ASIGNATURA (por asignatura)»: mayoría en mayúsculas, se normaliza igual. */
    private static function casiTodoMayusculas(string $texto): bool
    {
        $mayusculas = preg_match_all('/\p{Lu}/u', $texto);
        $minusculas = preg_match_all('/\p{Ll}/u', $texto);

        return $mayusculas > $minusculas;
    }
}
