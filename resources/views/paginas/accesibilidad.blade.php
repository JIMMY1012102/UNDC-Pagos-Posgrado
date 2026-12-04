@extends('layouts.market')
@section('marketPage', 'accessibility')
@section('title', 'Declaración de accesibilidad · UNDC Market · Posgrado')
@section('bodyClass', 'ux-accessibility-page')
@push('styles')
<style>
.market-accessibility{max-width:860px;margin:0 auto;padding:8px 0 24px;color:var(--ux-ink)}
.market-accessibility .ux-eyebrow{margin:0 0 8px;color:var(--ux-muted);font-size:14px;font-weight:600}
.market-accessibility h1{margin:0 0 18px;font-size:34px;font-weight:800;line-height:1.15}
.market-accessibility h2{margin:30px 0 10px;font-size:22px;font-weight:800}
.market-accessibility p,.market-accessibility li{color:var(--ux-muted);font-size:16px;line-height:1.7}
.market-accessibility a{color:var(--ux-green);font-weight:600;text-decoration:underline;text-underline-offset:3px}
.market-accessibility .status{padding:16px 18px;border-left:4px solid var(--ux-green);border-radius:12px;background:var(--ux-soft);color:var(--ux-ink)}
</style>
@endpush
@section('content')
<article class="market-accessibility" aria-labelledby="accessibilityStatementTitle">
  <p class="ux-eyebrow">Universidad Nacional de Cañete · UNDC Market</p>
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

</article>
@endsection
