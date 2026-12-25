<?php

namespace App\Modules\Catalogo\Http\Controllers;

use Illuminate\Http\Request;

class PortadaTiendaController
{
    public function __invoke(Request $request)
    {
        if ($request->query('login') === '1') {
            return redirect()->route('tienda.login');
        }

        if ($request->hasAny(['q', 'category', 'view'])) {
            return redirect('/tienda/catalogo'.($request->getQueryString() ? '?'.$request->getQueryString() : ''));
        }

        return view('paginas.inicio');
    }
}
