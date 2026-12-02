@extends('layouts.market')
@section('title', 'Declaración de accesibilidad · UNDC Market')
@section('marketPage', 'accessibility')
@section('content')
<style>
.market-accessibility{max-width:900px;margin:0 auto;padding:clamp(28px,5vw,64px) 20px;color:#173f30}
.market-accessibility h1{font-size:clamp(2rem,4vw,3rem);line-height:1.12;margin:0 0 18px}
.market-accessibility h2{font-size:1.25rem;margin:30px 0 10px}
.market-accessibility p,.market-accessibility li{font-size:1rem;line-height:1.7}
.market-accessibility a{color:#087b53;text-decoration:underline;text-underline-offset:3px}
.market-accessibility .status{padding:16px 18px;border-left:4px solid #087b53;background:#eff8f2;border-radius:8px}
</style>
<article class="market-accessibility" aria-labelledby="accessibilityStatementTitle">
  <p class="catalog-kicker">UNIVERSIDAD NACIONAL DE CAÑETE · UNDC MARKET</p>
  <h1 id="accessibilityStatementTitle">Declaración de accesibilidad</h1>
  <p>La Universidad Nacional de Cañete busca que la tienda virtual UNDC Market pueda ser utilizada por la mayor cantidad posible de personas, incluidas aquellas que navegan con teclado, tecnologías de asistencia o preferencias de movimiento y visualización adaptadas.</p>

  <h2>Estado de accesibilidad</h2>
  <p class="status"><strong>Estado: en mejora continua.</strong> A la fecha, UNDC Market incorpora funciones de accesibilidad, pero no cuenta con una auditoría integral que permita declarar conformidad total con WCAG 2.2 nivel AA. No afirmamos una conformidad que todavía no ha sido verificada.</p>

  <h2>Funciones disponibles</h2>
  <ul>
    <li>Navegación mediante teclado y estilos de foco en los controles principales.</li>
    <li>Panel de accesibilidad para ajustar el tamaño del texto y seleccionar temas de visualización.</li>
    <li>Respeto a la preferencia del navegador para reducir el movimiento en las interfaces que la implementan.</li>
    <li>Diseño adaptable a distintos anchos de pantalla.</li>
  </ul>

  <h2>Limitaciones y mejoras</h2>
  <p>Seguimos revisando contraste, ampliación de contenido, espaciado de texto, orden y visibilidad del foco, compatibilidad con lectores de pantalla y rendimiento. Algunas páginas o componentes pueden presentar barreras que aún no han sido identificadas o corregidas.</p>

  <h2>Comunicar una barrera de accesibilidad</h2>
  <p>Si encuentras una dificultad para consultar el catálogo, navegar, registrarte o utilizar alguna función, puedes comunicarla a la Oficina de Tecnologías de la Información:</p>
  <p><a href="mailto:oficina.oti@undc.edu.pe">oficina.oti@undc.edu.pe</a></p>
  <p>Para ayudarnos a reproducir el problema, indica la dirección de la página, la acción que intentabas realizar y, si lo deseas, el navegador o tecnología de asistencia que utilizas. No incluyas contraseñas ni datos personales sensibles.</p>

  <p><small>Última actualización: {{ now()->format('d/m/Y') }}.</small></p>
</article>
@endsection
