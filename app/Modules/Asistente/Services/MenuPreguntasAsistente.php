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
        private readonly PreguntasFrecuentesAsistente $faq,
        private readonly ?string $path = null,
    ) {
    }

    /**
     * Nodo listo para la API (la raíz si $id es null o «inicio»), o null si no existe.
     *
     * @return array{id: string, etiqueta: string, respuesta: ?string, hijos: list<array{id: string, etiqueta: string}>, relacionados: list<array{id: string, etiqueta: string}>, padre: ?string, nivel: int}|null
     */
    public function buscarOpcionDelMenu(?string $id = null): ?array
    {
        $tree = $this->cargarMenu();
        $id = ($id === null || $id === '') ? self::ROOT_ID : $id;

        if ($id === self::ROOT_ID) {
            return [
                'id' => self::ROOT_ID,
                'etiqueta' => 'Inicio',
                'respuesta' => null,
                'hijos' => $this->armarListaDeOpciones($tree, $tree['raiz']),
                'relacionados' => [],
                'padre' => null,
                'nivel' => 0,
            ];
        }

        $node = $tree['nodos'][$id] ?? null;

        if ($node === null) {
            return null;
        }

        return [
            'id' => $node['id'],
            'etiqueta' => $node['etiqueta'],
            'respuesta' => $node['respuesta'] ?? null,
            'hijos' => $this->armarListaDeOpciones($tree, $node['hijos']),
            'relacionados' => $this->armarListaDeOpciones($tree, $node['relacionados']),
            'padre' => $tree['padres'][$id] ?? self::ROOT_ID,
            'nivel' => $tree['niveles'][$id] ?? 1,
        ];
    }

    /** Temas de primer nivel (para el respaldo cuando la IA no responde). @return list<array{id: string, etiqueta: string}> */
    public function listarTemasPrincipales(): array
    {
        return $this->buscarOpcionDelMenu(self::ROOT_ID)['hijos'];
    }

    /** Respuesta de un nodo, o null si no existe o es solo un tema. */
    public function buscarRespuesta(string $id): ?string
    {
        return $this->buscarOpcionDelMenu($id)['respuesta'] ?? null;
    }

    /**
     * Valida la estructura del JSON ya decodificado.
     *
     * @return list<string> errores (vacío si es válido)
     */
    public static function validarMenu(mixed $data): array
    {
        if (! is_array($data) || ! isset($data['raiz'], $data['nodos']) || ! is_array($data['raiz']) || ! is_array($data['nodos'])) {
            return ['Estructura inválida: se esperan «raiz» y «nodos».'];
        }

        $errors = [];
        $nodes = [];

        foreach ($data['nodos'] as $position => $node) {
            $id = is_array($node) ? ($node['id'] ?? null) : null;

            if (! is_string($id) || $id === '' || $id === self::ROOT_ID || strlen($id) > 160) {
                $errors[] = "Nodo #{$position}: id inválido.";

                continue;
            }

            if (isset($nodes[$id])) {
                $errors[] = "Id duplicado: {$id}.";

                continue;
            }

            $label = $node['etiqueta'] ?? null;

            if (! is_string($label) || trim($label) === '' || mb_strlen($label) > self::MAX_LABEL) {
                $errors[] = "{$id}: la etiqueta debe tener entre 1 y ".self::MAX_LABEL.' caracteres.';
            }

            $answer = $node['respuesta'] ?? null;

            if ($answer !== null && (! is_string($answer) || trim($answer) === '' || mb_strlen($answer) > self::MAX_ANSWER)) {
                $errors[] = "{$id}: la respuesta debe tener entre 1 y ".self::MAX_ANSWER.' caracteres.';
            }

            foreach (['hijos', 'relacionados'] as $field) {
                if (isset($node[$field]) && (! is_array($node[$field]) || ! array_is_list($node[$field]))) {
                    $errors[] = "{$id}: «{$field}» debe ser una lista de ids.";
                }
            }

            $nodes[$id] = $node;
        }

        $topics = count($data['raiz']);

        if ($topics < self::MIN_TOPICS || $topics > self::MAX_TOPICS) {
            $errors[] = 'La raíz debe tener entre '.self::MIN_TOPICS.' y '.self::MAX_TOPICS.' temas.';
        }

        if ($errors !== []) {
            return $errors;
        }

        $parents = [];
        $walk = function (string $id, int $level, array $path) use (&$walk, &$errors, &$parents, $nodes): void {
            if (! isset($nodes[$id])) {
                $errors[] = "Id inexistente: {$id}.";

                return;
            }

            if (in_array($id, $path, true)) {
                $errors[] = "Ciclo en el menú: {$id}.";

                return;
            }

            if (isset($parents[$id])) {
                $errors[] = "{$id} aparece bajo más de un padre.";

                return;
            }

            if ($level > self::MAX_LEVELS) {
                $errors[] = "{$id}: el menú supera ".self::MAX_LEVELS.' niveles.';

                return;
            }

            $parents[$id] = true;
            $children = $nodes[$id]['hijos'] ?? [];

            if ($children === [] && ! isset($nodes[$id]['respuesta'])) {
                $errors[] = "{$id}: una hoja necesita respuesta.";
            }

            foreach ($children as $child) {
                is_string($child) ? $walk($child, $level + 1, [...$path, $id]) : $errors[] = "{$id}: hijo inválido.";
            }
        };

        foreach ($data['raiz'] as $topic) {
            is_string($topic) ? $walk($topic, 1, []) : $errors[] = 'Tema de raíz inválido.';
        }

        foreach (array_diff_key($nodes, $parents) as $id => $_) {
            $errors[] = "{$id}: no se puede llegar desde la raíz.";
        }

        foreach ($nodes as $id => $node) {
            $related = $node['relacionados'] ?? [];

            if (count($related) > self::MAX_RELATED) {
                $errors[] = "{$id}: máximo ".self::MAX_RELATED.' relacionados.';
            }

            foreach ($related as $target) {
                if (! is_string($target) || ! isset($nodes[$target]) || $target === $id || ! isset($nodes[$target]['respuesta'])) {
                    $errors[] = "{$id}: relacionado inválido (".(is_string($target) ? $target : '?').').';
                }
            }

            if (isset($node['respuesta']) && ($node['hijos'] ?? []) === [] && ($node['relacionados'] ?? []) === []) {
                $errors[] = "{$id}: una respuesta final debe ofrecer entre 1 y ".self::MAX_RELATED.' relacionados.';
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * Árbol normalizado: raiz, nodos (con hijos/relacionados), padres y niveles.
     *
     * @return array{raiz: list<string>, nodos: array<string, array<string, mixed>>, padres: array<string, string>, niveles: array<string, int>}
     */
    private function cargarMenu(): array
    {
        $path = $this->path ?? base_path('docs/OTIA_MENU.json');

        if (! is_file($path) || ! is_readable($path)) {
            return $this->armarMenuConPreguntasFrecuentes();
        }

        $key = 'asistente.menu.'.md5($path).'.'.(int) filemtime($path);

        return Cache::remember($key, 3600, function () use ($path): array {
            $data = json_decode((string) file_get_contents($path), true);
            $errors = self::validarMenu($data);

            if ($errors !== []) {
                Log::warning('OTIA: docs/OTIA_MENU.json inválido; se usa la lista plana.', ['errores' => array_slice($errors, 0, 5)]);

                return $this->armarMenuConPreguntasFrecuentes();
            }

            return $this->armarMenu($data);
        });
    }

    /** @param array<string, mixed> $data */
    private function armarMenu(array $data): array
    {
        $nodes = [];

        foreach ($data['nodos'] as $node) {
            $nodes[$node['id']] = [
                'id' => $node['id'],
                'etiqueta' => $node['etiqueta'],
                'respuesta' => $node['respuesta'] ?? null,
                'hijos' => array_values($node['hijos'] ?? []),
                'relacionados' => array_values($node['relacionados'] ?? []),
            ];
        }

        $parents = [];
        $levels = [];
        $walk = function (string $id, string $parent, int $level) use (&$walk, &$parents, &$levels, $nodes): void {
            $parents[$id] = $parent;
            $levels[$id] = $level;

            foreach ($nodes[$id]['hijos'] as $child) {
                $walk($child, $id, $level + 1);
            }
        };

        foreach ($data['raiz'] as $topic) {
            $walk($topic, self::ROOT_ID, 1);
        }

        return ['raiz' => array_values($data['raiz']), 'nodos' => $nodes, 'padres' => $parents, 'niveles' => $levels];
    }

    /** Respaldo: la lista plana de T104 como un solo nivel de hojas. */
    private function armarMenuConPreguntasFrecuentes(): array
    {
        $nodes = [];

        foreach ($this->faq->listarPreguntas() as $item) {
            $nodes[$item['id']] = [
                'id' => $item['id'],
                'etiqueta' => $item['pregunta'],
                'respuesta' => $this->faq->buscarRespuesta($item['id']),
                'hijos' => [],
                'relacionados' => [],
            ];
        }

        $ids = array_keys($nodes);

        return [
            'raiz' => $ids,
            'nodos' => $nodes,
            'padres' => array_fill_keys($ids, self::ROOT_ID),
            'niveles' => array_fill_keys($ids, 1),
        ];
    }

    /** @return list<array{id: string, etiqueta: string}> */
    private function armarListaDeOpciones(array $tree, array $ids): array
    {
        $refs = [];

        foreach ($ids as $id) {
            if (isset($tree['nodos'][$id])) {
                $refs[] = ['id' => $id, 'etiqueta' => $tree['nodos'][$id]['etiqueta']];
            }
        }

        return $refs;
    }
}
