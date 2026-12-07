@php
    $footerInfoLinks = [
        ['https://www.transparencia.gob.pe/enlaces/pte_transparencia_enlaces.aspx?id_entidad=15357', 'Transparencia Estándar', true],
        ['https://web.undc.edu.pe/transparencia-universitaria/', 'Transparencia Universitaria', true],
        ['https://web.undc.edu.pe/terminos-y-condiciones/', 'Términos y condiciones', true],
        ['https://web.undc.edu.pe/pdatospersonales/', 'Política de privacidad', true],
        ['https://reclamos.servicios.gob.pe/?institution_id=234', 'Libro de Reclamaciones', true],
        ['mailto:oficina.oti@undc.edu.pe', 'Soporte', false],
        ['https://web.undc.edu.pe/', 'Acerca de', true],
        ['mailto:tramite@undc.edu.pe', 'Contáctanos', false],
    ];
    $footerSocialLinks = [
        ['https://www.facebook.com/Unicanete.peru', 'Facebook de la UNDC', 'facebook'],
        ['https://www.instagram.com/undc2026/', 'Instagram de la UNDC', 'instagram'],
        ['https://www.youtube.com/@Unicanete', 'YouTube de la UNDC', 'youtube'],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/undc-portada.css') }}?v={{ filemtime(public_path('css/undc-portada.css')) }}">
<footer id="ayuda" class="undc-footer" aria-label="Información legal y de contacto">
    <div class="undc-footer-main">
        <div class="undc-footer-grid">
            <section class="undc-footer-brand" aria-label="UNDC Market">
                <a class="undc-footer-brand-lockup" href="{{ route('inicio') }}" aria-label="UNDC Market, inicio">
                    <img src="{{ asset('assets/portada/escudo-undc-104.webp') }}" alt="" width="64" height="64" loading="lazy">
                    <span><strong>UNDC Market</strong><small>Escuela de Posgrado</small></span>
                </a>
                <span class="undc-footer-color-rule" aria-hidden="true"></span>
                <p>Tienda virtual de trámites de la Escuela de Posgrado de la Universidad Nacional de Cañete.</p>
                <div class="undc-footer-social" aria-label="Redes sociales y correo electrónico">
                    @foreach ($footerSocialLinks as [$href, $label, $network])
                        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}">
                            @if ($network === 'facebook')
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 21v-8h3l.5-3H14V8c0-.9.3-1.5 1.6-1.5h2V3.8c-.8-.1-1.7-.2-2.6-.2-2.7 0-4.5 1.6-4.5 4.6V10H8v3h2.5v8H14Z"></path></svg>
                            @elseif ($network === 'instagram')
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><path d="M17.5 6.5h.01"></path></svg>
                            @else
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 8s-.2-1.5-.8-2.2c-.8-.8-1.7-.8-2.1-.9C16.2 4.7 12 4.7 12 4.7h0s-4.2 0-7.1.2c-.4.1-1.3.1-2.1.9C2.2 6.5 2 8 2 8s-.2 1.8-.2 3.5v1.1c0 1.7.2 3.5.2 3.5s.2 1.5.8 2.2c.8.8 1.9.8 2.4.9 1.7.2 6.8.2 6.8.2s4.2 0 7.1-.2c.4-.1 1.3-.1 2.1-.9.6-.7.8-2.2.8-2.2s.2-1.8.2-3.5v-1.1C22.2 9.8 22 8 22 8Z"></path><path d="m10 9 5 3-5 3V9Z"></path></svg>
                            @endif
                        </a>
                    @endforeach
                    <a href="mailto:tramite@undc.edu.pe" aria-label="Enviar correo a tramite@undc.edu.pe">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                    </a>
                </div>
            </section>

            <nav class="undc-footer-info" aria-labelledby="undcFooterInfoTitle">
                <h2 id="undcFooterInfoTitle"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 9 10-5 10 5-10 5L2 9Zm4 3v5c3 3 9 3 12 0v-5l-6 3-6-3Z"></path></svg>Información</h2>
                <ul>
                    @foreach ($footerInfoLinks as [$href, $label, $external])
                        <li><a href="{{ $href }}" @if($external) target="_blank" rel="noopener noreferrer" @endif><span aria-hidden="true">›</span>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <section class="undc-footer-contact" aria-labelledby="undcFooterContactTitle">
                <h2 id="undcFooterContactTitle"><svg class="undc-footer-pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-7.2 8-13a8 8 0 1 0-16 0c0 5.8 8 13 8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"></path></svg>Universidad Nacional de Cañete</h2>
                <address>
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 7h2m4 0h2M8 11h2m4 0h2m-8 4h2m4 0h2m-5 6v-4h4v4"></path></svg>RUC 20491363402</span>
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-7.2 8-13a8 8 0 1 0-16 0c0 5.8 8 13 8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"></path></svg>Jr. San Agustín 124, San Vicente de Cañete</span>
                    <a href="tel:+51993573589"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 3a14 14 0 0 1-7-7l3-2-2-6Z"></path></svg>(+51) 993 573 589</a>
                    <a href="mailto:tramite@undc.edu.pe"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>tramite@undc.edu.pe</a>
                </address>
            </section>
        </div>
    </div>
    <div class="undc-footer-bottom">
        <div><img src="{{ asset('assets/portada/escudo-undc-104.webp') }}" width="32" height="32" alt="" loading="lazy"><span>Universidad Nacional de Cañete <i aria-hidden="true">•</i> Escuela de Posgrado</span></div>
        <p><em>“Formación de excelencia, compromiso con el futuro”</em><span class="undc-footer-bottom-divider" aria-hidden="true"></span><span class="undc-footer-stripes" aria-hidden="true"></span></p>
    </div>
</footer>
