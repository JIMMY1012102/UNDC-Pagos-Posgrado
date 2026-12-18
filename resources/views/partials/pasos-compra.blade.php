@php
    $actual = max(1, min(4, (int) ($actual ?? 1)));
    $completo = (bool) ($completo ?? false);
    $pasos = ['Elige tu trámite', 'Identifícate', 'Genera tu pedido', 'Paga en línea'];
@endphp
<ol class="payment-progress" aria-label="Etapas de la compra">
    @foreach ($pasos as $indice => $texto)
        @php $numero = $indice + 1; $hecho = $completo || $numero < $actual; @endphp
        <li class="{{ $hecho ? 'is-complete' : ($numero === $actual ? 'is-current' : 'is-upcoming') }}" @if (!$hecho && $numero === $actual) aria-current="step" @endif>
            <span aria-hidden="{{ $hecho ? 'true' : 'false' }}">{{ $hecho ? '✓' : $numero }}</span>
            <span class="payment-progress-label">{{ $texto }}</span>
        </li>
    @endforeach
</ol>
