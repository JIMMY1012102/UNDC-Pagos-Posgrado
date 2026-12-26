<?php

namespace App\Modules\Asistente\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Menú guiado de OTIA en árbol (docs/OTIA_MENU.json), navegable sin IA.
 * Si el JSON falta o es inválido, se vuelve a la lista plana de preguntas frecuentes (T104).
 */
class MenuPreguntasAsistente
{
    public const ROOT_ID = 'inicio';
    public const MAX_LABEL = 40;
    public const MAX_ANSWER = 350;
    public const MAX_LEVELS = 3;
    public const MIN_TOPICS = 4;
    public const MAX_TOPICS = 6;
    public const MAX_RELATED = 3;

    public function __construct(
        private readonly PreguntasFrecuentesAsistente $preguntasFrecuentesAsistente,
        private readonly ?string $rutaMenu = null,
    ) {
    }

    /**
     * Nodo listo para la API (la raíz si $idNodo es null o «inicio»), o null si no existe.
     *
     * @return array{id: string, etiqueta: string, respuesta: ?string, hijos: list<array{id: string, etiqueta: string}>, relacionados: list<array{id: string, etiqueta: string}>, padre: ?string, nivel: int}|null
     */
    public function buscarOpcionDelMenu(?string $idNodo = null): ?array
    {
        $menu = $this->cargarMenu();
        $idNodo = ($idNodo === null || $idNodo === '') ? self::ROOT_ID : $idNodo;

        if ($idNodo === self::ROOT_ID) {
            return [
                'id' => self::ROOT_ID,
                'etiqueta' => 'Inicio',
                'respuesta' => null,
                'hijos' => $this->armarListaDeOpciones($menu, $menu['raiz']),
                'relacionados' => [],
                'padre' => null,
                'nivel' => 0,
            ];
        }

        $nodo = $menu['nodos'][$idNodo] ?? null;

        if ($nodo === null) {
            return null;
        }

        return [
            'id' => $nodo['id'],
            'etiqueta' => $nodo['etiqueta'],
            'respuesta' => $nodo['respuesta'] ?? null,
            'hijos' => $this->armarListaDeOpciones($menu, $nodo['hijos']),
            'relacionados' => $this->armarListaDeOpciones($menu, $nodo['relacionados']),
            'padre' => $menu['padres'][$idNodo] ?? self::ROOT_ID,
            'nivel' => $menu['niveles'][$idNodo] ?? 1,
        ];
    }

    /** Temas de primer nivel (para el respaldo cuando la IA no responde). @return list<array{id: string, etiqueta: string}> */
    public function listarTemasPrincipales(): array
    {
        return $this->buscarOpcionDelMenu(self::ROOT_ID)['hijos'];
    }

    /** Respuesta de un nodo, o null si no existe o es solo un tema. */
    public function buscarRespuesta(string $idNodo): ?string
    {
        return $this->buscarOpcionDelMenu($idNodo)['respuesta'] ?? null;
    }

    /**
     * Valida la estructura del JSON ya decodificado.
     *
     * @return list<string> errores (vacío si es válido)
     */
    public static function validarMenu(mixed $datosMenu): array
    {
        if (! is_array($datosMenu) || ! isset($datosMenu['raiz'], $datosMenu['nodos']) || ! is_array($datosMenu['raiz']) || ! is_array($datosMenu['nodos'])) {
            return ['Estructura inválida: se esperan «raiz» y «nodos».'];
        }

        $errores = [];
        $nodos = [];

        foreach ($datosMenu['nodos'] as $posicion => $nodo) {
            $idNodo = is_array($nodo) ? ($nodo['id'] ?? null) : null;

            if (! is_string($idNodo) || $idNodo === '' || $idNodo === self::ROOT_ID || strlen($idNodo) > 160) {
                $errores[] = "Nodo #{$posicion}: id inválido.";

                continue;
            }

            if (isset($nodos[$idNodo])) {
                $errores[] = "Id duplicado: {$idNodo}.";

                continue;
            }

            $etiqueta = $nodo['etiqueta'] ?? null;

            if (! is_string($etiqueta) || trim($etiqueta) === '' || mb_strlen($etiqueta) > self::MAX_LABEL) {
                $errores[] = "{$idNodo}: la etiqueta debe tener entre 1 y ".self::MAX_LABEL.' caracteres.';
            }

            $respuesta = $nodo['respuesta'] ?? null;

            if ($respuesta !== null && (! is_string($respuesta) || trim($respuesta) === '' || mb_strlen($respuesta) > self::MAX_ANSWER)) {
                $errores[] = "{$idNodo}: la respuesta debe tener entre 1 y ".self::MAX_ANSWER.' caracteres.';
            }

            foreach (['hijos', 'relacionados'] as $campo) {
                if (isset($nodo[$campo]) && (! is_array($nodo[$campo]) || ! array_is_list($nodo[$campo]))) {
                    $errores[] = "{$idNodo}: «{$campo}» debe ser una lista de ids.";
                }
            }

            $nodos[$idNodo] = $nodo;
        }

        $totalTemas = count($datosMenu['raiz']);

        if ($totalTemas < self::MIN_TOPICS || $totalTemas > self::MAX_TOPICS) {
            $errores[] = 'La raíz debe tener entre '.self::MIN_TOPICS.' y '.self::MAX_TOPICS.' temas.';
        }

        if ($errores !== []) {
            return $errores;
        }

        $nodosVisitados = [];
        $recorrerNodo = function (string $idNodo, int $nivel, array $nodosAnteriores) use (&$recorrerNodo, &$errores, &$nodosVisitados, $nodos): void {
            if (! isset($nodos[$idNodo])) {
                $errores[] = "Id inexistente: {$idNodo}.";

                return;
            }

            if (in_array($idNodo, $nodosAnteriores, true)) {
                $errores[] = "Ciclo en el menú: {$idNodo}.";

                return;
            }

            if (isset($nodosVisitados[$idNodo])) {
                $errores[] = "{$idNodo} aparece bajo más de un padre.";

                return;
            }

            if ($nivel > self::MAX_LEVELS) {
                $errores[] = "{$idNodo}: el menú supera ".self::MAX_LEVELS.' niveles.';

                return;
            }

            $nodosVisitados[$idNodo] = true;
            $hijos = $nodos[$idNodo]['hijos'] ?? [];

            if ($hijos === [] && ! isset($nodos[$idNodo]['respuesta'])) {
                $errores[] = "{$idNodo}: una hoja necesita respuesta.";
            }

            foreach ($hijos as $hijo) {
                is_string($hijo) ? $recorrerNodo($hijo, $nivel + 1, [...$nodosAnteriores, $idNodo]) : $errores[] = "{$idNodo}: hijo inválido.";
            }
        };

        foreach ($datosMenu['raiz'] as $tema) {
            is_string($tema) ? $recorrerNodo($tema, 1, []) : $errores[] = 'Tema de raíz inválido.';
        }

        foreach (array_diff_key($nodos, $nodosVisitados) as $idNodo => $_) {
            $errores[] = "{$idNodo}: no se puede llegar desde la raíz.";
        }

        foreach ($nodos as $idNodo => $nodo) {
            $relacionados = $nodo['relacionados'] ?? [];

            if (count($relacionados) > self::MAX_RELATED) {
                $errores[] = "{$idNodo}: máximo ".self::MAX_RELATED.' relacionados.';
            }

            foreach ($relacionados as $relacionado) {
                if (! is_string($relacionado) || ! isset($nodos[$relacionado]) || $relacionado === $idNodo || ! isset($nodos[$relacionado]['respuesta'])) {
                    $errores[] = "{$idNodo}: relacionado inválido (".(is_string($relacionado) ? $relacionado : '?').').';
                }
            }

            if (isset($nodo['respuesta']) && ($nodo['hijos'] ?? []) === [] && ($nodo['relacionados'] ?? []) === []) {
                $errores[] = "{$idNodo}: una respuesta final debe ofrecer entre 1 y ".self::MAX_RELATED.' relacionados.';
            }
        }

        return array_values(array_unique($errores));
    }

    /**
     * Árbol normalizado: raiz, nodos (con hijos/relacionados), padres y niveles.
     *
     * @return array{raiz: list<string>, nodos: array<string, array<string, mixed>>, padres: array<string, string>, niveles: array<string, int>}
     */
    private function cargarMenu(): array
    {
        $rutaMenu = $this->rutaMenu ?? base_path('docs/OTIA_MENU.json');

        if (! is_file($rutaMenu) || ! is_readable($rutaMenu)) {
            return $this->armarMenuConPreguntasFrecuentes();
        }

        $claveCache = 'asistente.menu.'.md5($rutaMenu).'.'.(int) filemtime($rutaMenu);

        return Cache::remember($claveCache, 3600, function () use ($rutaMenu): array {
            $datosMenu = json_decode((string) file_get_contents($rutaMenu), true);
            $errores = self::validarMenu($datosMenu);

            if ($errores !== []) {
                Log::warning('OTIA: docs/OTIA_MENU.json inválido; se usa la lista plana.', ['errores' => array_slice($errores, 0, 5)]);

                return $this->armarMenuConPreguntasFrecuentes();
            }

            return $this->armarMenu($datosMenu);
        });
    }

    /** @param array<string, mixed> $datosMenu */
    private function armarMenu(array $datosMenu): array
    {
        $nodos = [];

        foreach ($datosMenu['nodos'] as $nodo) {
            $nodos[$nodo['id']] = [
                'id' => $nodo['id'],
                'etiqueta' => $nodo['etiqueta'],
                'respuesta' => $nodo['respuesta'] ?? null,
                'hijos' => array_values($nodo['hijos'] ?? []),
                'relacionados' => array_values($nodo['relacionados'] ?? []),
            ];
        }

        $padres = [];
        $niveles = [];
        $recorrerNodo = function (string $idNodo, string $padre, int $nivel) use (&$recorrerNodo, &$padres, &$niveles, $nodos): void {
            $padres[$idNodo] = $padre;
            $niveles[$idNodo] = $nivel;

            foreach ($nodos[$idNodo]['hijos'] as $hijo) {
                $recorrerNodo($hijo, $idNodo, $nivel + 1);
            }
        };

        foreach ($datosMenu['raiz'] as $tema) {
            $recorrerNodo($tema, self::ROOT_ID, 1);
        }

        return ['raiz' => array_values($datosMenu['raiz']), 'nodos' => $nodos, 'padres' => $padres, 'niveles' => $niveles];
    }

    /** Respaldo: la lista plana de T104 como un solo nivel de hojas. */
    private function armarMenuConPreguntasFrecuentes(): array
    {
        $nodos = [];

        foreach ($this->preguntasFrecuentesAsistente->listarPreguntas() as $preguntaFrecuente) {
            $nodos[$preguntaFrecuente['id']] = [
                'id' => $preguntaFrecuente['id'],
                'etiqueta' => $preguntaFrecuente['pregunta'],
                'respuesta' => $this->preguntasFrecuentesAsistente->buscarRespuesta($preguntaFrecuente['id']),
                'hijos' => [],
                'relacionados' => [],
            ];
        }

        $idsNodos = array_keys($nodos);

        return [
            'raiz' => $idsNodos,
            'nodos' => $nodos,
            'padres' => array_fill_keys($idsNodos, self::ROOT_ID),
            'niveles' => array_fill_keys($idsNodos, 1),
        ];
    }

    /** @return list<array{id: string, etiqueta: string}> */
    private function armarListaDeOpciones(array $menu, array $idsNodos): array
    {
        $opciones = [];

        foreach ($idsNodos as $idNodo) {
            if (isset($menu['nodos'][$idNodo])) {
                $opciones[] = ['id' => $idNodo, 'etiqueta' => $menu['nodos'][$idNodo]['etiqueta']];
            }
        }

        return $opciones;
    }
}
