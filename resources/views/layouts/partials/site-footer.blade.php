@php
    $uxInfoLinks = [
        ['mailto:oficina.oti@undc.edu.pe', 'Centro de ayuda', false],
        ['https://www.transparencia.gob.pe/enlaces/pte_transparencia_enlaces.aspx?id_entidad=15357', 'Transparencia Estándar', true],
        ['https://web.undc.edu.pe/transparencia-universitaria/', 'Transparencia Universitaria', true],
        ['https://web.undc.edu.pe/terminos-y-condiciones/', 'Términos y condiciones', true],
        ['https://web.undc.edu.pe/pdatospersonales/', 'Política de privacidad', true],
        ['/tienda/accesibilidad', 'Declaración de accesibilidad', false],
        ['https://reclamos.servicios.gob.pe/?institution_id=234', 'Libro de Reclamaciones', true],
    ];
@endphp
@if (!empty($compact))
<footer id="ayuda" class="ux-footer ux-footer-compact" aria-label="Información legal y de contacto">
<div class="ux-footer-compact-inner">
<nav aria-label="Información">
@foreach ($uxInfoLinks as [$href, $label, $external])
<a href="{{ $href }}" @if($external) target="_blank" rel="noopener noreferrer" @endif>{{ $label }}</a>
@endforeach
</nav>
<address><span>Universidad Nacional de Cañete · RUC 20491363402</span><a href="mailto:tramite@undc.edu.pe">tramite@undc.edu.pe</a></address>
</div>
</footer>
@else
<footer id="ayuda" class="ux-footer" aria-label="Información legal y de contacto">
<div class="ux-footer-grid">
<div>
<div class="ux-footer-brand"><img src="{{ asset('assets/marca/escudo-undc-104.webp') }}" alt="" width="52" height="52" loading="lazy"><span data-no-translate><strong>UNDC Market</strong><small>Escuela de Posgrado</small></span></div>
<p>Tienda virtual de trámites de la Escuela de Posgrado de la Universidad Nacional de Cañete.</p>
</div>
<nav aria-labelledby="uxFooterInfo">
<h2 id="uxFooterInfo">Información</h2>
<ul>
@foreach ($uxInfoLinks as [$href, $label, $external])
<li><a href="{{ $href }}" @if($external) target="_blank" rel="noopener noreferrer" @endif>{{ $label }}</a></li>
@endforeach
</ul>
</nav>
<div>
<h2>Universidad Nacional de Cañete</h2>
<address>
<span>RUC 20491363402</span>
<span>Jr. San Agustín 124, San Vicente de Cañete</span>
<a href="tel:+51993573589">(+51) 993 573 589</a>
<a href="mailto:tramite@undc.edu.pe">tramite@undc.edu.pe</a>
</address>
</div>
</div>
<div class="ux-footer-bottom">Universidad Nacional de Cañete · Escuela de Posgrado</div>
</footer>
@endif
