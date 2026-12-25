@php
    $brand = $site['brand'] ?? [];
    $topbar = $site['topbar'] ?? [];
    $footer = $site['footer'] ?? [];
@endphp

<footer class="kck-footer">
    <div class="kck-container">
        <div class="kck-footer__grid">
            <div>
                <h3>About {{ $brand['name'] ?? 'KCK' }}</h3>
                <p>{{ $footer['about_text'] ?? 'KCK Ref & Air Conditioners delivers certified residential AC servicing, commercial VRF/split installations, and industrial cold-room refrigeration engineering across Sri Lanka.' }}</p>
                <div class="kck-footer__emergency">
                    <span>24/7 Emergency Breakdown:</span>
                    <a href="tel:{{ preg_replace('/\s+/', '', $topbar['emergency_phone'] ?? '+94773652560') }}">
                        {{ $topbar['emergency_phone'] ?? '+94 77 365 2560' }}
                    </a>
                </div>
            </div>

            <div>
                <h3>Quick Links</h3>
                <ul class="kck-footer__links">
                    @foreach($footer['quick_links'] ?? [
                        ['label' => 'About Company', 'href' => '/about'],
                        ['label' => 'Our Services', 'href' => '/services'],
                        ['label' => 'Recent Projects', 'href' => '/projects'],
                        ['label' => 'Our Technicians', 'href' => '/team'],
                        ['label' => 'Maintenance Plans', 'href' => '/pricing'],
                        ['label' => 'Client FAQ', 'href' => '/faq'],
                        ['label' => 'Contact & Estimate', 'href' => '/contact'],
                    ] as $qLink)
                        <li><a href="{{ url($qLink['href'] ?? '/') }}">_ {{ $qLink['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3>Contact Info</h3>
                <ul class="kck-footer__contact">
                    @if(!empty($topbar['location']))
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                            <span>{{ $topbar['location'] }}</span>
                        </li>
                    @endif
                    @if(!empty($topbar['phone']))
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">call</span>
                            <a href="{{ $topbar['phone_href'] ?? '#' }}">{{ $topbar['phone'] }}</a>
                        </li>
                    @endif
                    @if(!empty($topbar['email']))
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                            <a href="mailto:{{ $topbar['email'] }}">{{ $topbar['email'] }}</a>
                        </li>
                    @endif
                    @if(!empty($topbar['hours']))
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                            <span>{{ $topbar['hours'] }}</span>
                        </li>
                    @endif
                </ul>
            </div>

            <div>
                <h3>{{ $footer['callback_title'] ?? 'Quick Callback' }}</h3>
                <p>{{ $footer['callback_text'] ?? 'Leave your phone or email for maintenance reminders and seasonal AC service offers.' }}</p>
                <form id="kckNewsletterForm" class="kck-newsletter">
                    <input type="text" name="contact" placeholder="Email or Phone Number" aria-label="Email or Phone Number" required>
                    <button type="submit" class="kck-btn kck-btn--orange kck-btn--rect" style="width: 100%;">Subscribe Now</button>
                </form>
                <p id="kckNewsletterMsg" style="color: #86efac; font-size: 13px; margin-top: 8px;" role="status" hidden>
                    Thank you — we have noted your contact details.
                </p>
            </div>
        </div>

        <div class="kck-footer__bottom">
            <span>{{ $footer['copyright'] ?? ('© ' . date('Y') . ' KCK Ref & Air Conditioners. All Rights Reserved.') }}</span>
            <div style="display: flex; gap: 18px; align-items: center;">
                <a href="{{ $brand['portal_url'] ?? '/admin' }}" style="color: #ffffff; font-weight: 600;">Admin &amp; Staff Dispatch Login →</a>
            </div>
        </div>
    </div>
</footer>
