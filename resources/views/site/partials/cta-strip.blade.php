@php
    $cta = $site['cta_strip'] ?? [];
@endphp

<section class="kck-cta-strip" aria-label="Get started callout">
    <div class="kck-container kck-cta-strip__inner">
        <div>
            <h2>{{ $cta['title'] ?? 'Ready to restore peak cooling performance?' }}</h2>
            @if(!empty($cta['subtitle']))
                <p style="margin-top: 6px;">{{ $cta['subtitle'] }}</p>
            @endif
        </div>
        <a class="kck-btn kck-btn--orange" href="{{ url($cta['button_href'] ?? '/contact') }}">
            <span>{{ $cta['button_label'] ?? 'Contact Now' }}</span>
        </a>
    </div>
</section>
