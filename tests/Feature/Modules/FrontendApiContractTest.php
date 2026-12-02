<?php

namespace Tests\Feature\Modules;

use Tests\TestCase;

class FrontendApiContractTest extends TestCase
{
    private function normalize(string $uri): string
    {
        $uri = '/'.ltrim(explode('?', $uri)[0], '/');
        $uri = preg_replace('/\{[^}]*\}/', '{x}', $uri);

        return rtrim(preg_replace('#(/\{x\})+#', '/{x}', $uri), '/');
    }

    /** @return array<string, string> uri normalizada => archivo JS */
    private function frontendUrls(): array
    {
        $found = [];
        foreach (glob(base_path('public/js/*.js')) as $file) {
            $source = file_get_contents($file);
            preg_match_all('/\b(?:api|fetch)\(\s*((?:\'[^\']*\'|"[^"]*"|`[^`]*`|\s*\+\s*|[\w$.]+(?:\([^()]*\))?)+)/', $source, $calls);
            foreach ($calls[1] as $expression) {
                preg_match_all('/\'([^\']*)\'|"([^"]*)"|`([^`]*)`|\+\s*([\w$.]+(?:\([^()]*\))?)/', $expression, $tokens, PREG_SET_ORDER);
                $path = '';
                foreach ($tokens as $token) {
                    $literal = ($token[1] ?? '') !== '' ? $token[1] : (($token[2] ?? '') !== '' ? $token[2] : ($token[3] ?? ''));
                    $path .= (isset($token[4]) && $token[4] !== '') ? '{x}' : preg_replace('/\$\{[^}]*\}/', '{x}', $literal);
                    if (str_contains($path, '?')) {
                        break;
                    }
                }
                if ($path !== '' && $path[0] !== '/' && basename($file) === 'undc-orders.js') {
                    $path = '/api/v1/tienda/'.$path;
                }
                $path = $this->normalize($path);
                if (str_starts_with($path, '/api/v1/') && $path !== '/api/v1/tienda/{x}') {
                    $found[$path] = basename($file);
                }
            }
        }

        return $found;
    }

    public function test_every_api_url_used_by_frontend_exists(): void
    {
        $routes = [];
        foreach (app('router')->getRoutes() as $route) {
            $routes[$this->normalize($route->uri())] = true;
        }

        $urls = $this->frontendUrls();
        $this->assertNotEmpty($urls, 'No se detectaron URLs de API en public/js.');
        $missing = [];
        foreach ($urls as $url => $file) {
            if (! isset($routes[$url])) {
                $missing[] = $url.' ('.$file.')';
            }
        }
        $this->assertSame([], $missing, 'URLs usadas por el frontend sin ruta: '.implode(', ', $missing));
    }

    public function test_every_view_folder_matches_a_module(): void
    {
        $modules = array_map(fn ($p) => strtolower(basename($p)), glob(base_path('app/Modules/*'), GLOB_ONLYDIR));
        foreach (glob(base_path('resources/views/modules/*'), GLOB_ONLYDIR) as $folder) {
            $this->assertContains(strtolower(basename($folder)), $modules, 'La carpeta de vistas '.basename($folder).' no corresponde a un módulo.');
        }
    }
}
