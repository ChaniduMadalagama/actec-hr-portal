@extends('layouts.public')

@section('content')
    @php
        $allMembers = $site['team']['items'] ?? [];
        $topbar = $site['topbar'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => strtoupper($member['name'] ?? ($site['page_banners']['team_details'] ?? 'TECHNICIAN DETAILS')),
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Our Technicians', 'href' => url('/team')],
            ['label' => $member['name'] ?? 'Profile'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container kck-sidebar-layout">
            <aside class="kck-sidebar" aria-label="Technician profile and team list">
                <div class="kck-side-card">
                    @if(!empty($member['image']))
                        <img class="kck-team-profile-img" src="{{ $member['image'] }}" alt="{{ $member['name'] ?? 'Technician' }}">
                    @endif
                    <h3 style="font-size: 26px;">{{ $member['name'] ?? '' }}</h3>
                    <div class="kck-team-profile-role">{{ $member['role'] ?? '' }}</div>
                    @if(!empty($member['experience']))
                        <span class="kck-filter-pill is-active" style="display: inline-flex; align-items: center; height: 34px; font-size: 14px;">
                            {{ $member['experience'] }}
                        </span>
                    @endif

                    <div class="kck-side-contact" style="margin-top: 18px;">
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">engineering</span>
                            <span>{{ $member['specialty'] ?? 'HVAC & Refrigeration' }}</span>
                        </div>
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">call</span>
                            <span>{{ $member['phone'] ?? ($topbar['phone'] ?? '') }}</span>
                        </div>
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                            <span>{{ $member['email'] ?? ($topbar['email'] ?? '') }}</span>
                        </div>
                    </div>
                </div>

                <div class="kck-side-card">
                    <h4>Engineering <span>Team</span></h4>
                    <nav class="kck-side-nav" aria-label="Team members">
                        @foreach($allMembers as $m)
                            <a
                                href="{{ url('/team/' . ($m['slug'] ?? '')) }}"
                                class="{{ ($m['slug'] ?? '') === ($member['slug'] ?? '') ? 'is-current' : '' }}"
                            >
                                <span>{{ $m['name'] ?? '' }}</span>
                                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            </aside>

            <div class="kck-main-col">
                <h2>Biography</h2>
                @foreach((array)($member['bio'] ?? []) as $para)
                    <p class="kck-prose-p">{{ $para }}</p>
                @endforeach

                <h3>Qualifications &amp; Technical Proficiency</h3>
                @if(!empty($member['qualifications']))
                    <p class="kck-prose-p">{{ $member['qualifications'] }}</p>
                @endif

                @if(!empty($member['skills']))
                    <div class="kck-skills-two-col">
                        @foreach($member['skills'] as $sk)
                            <div>
                                <div class="kck-skill-bar__head">
                                    <span>{{ $sk['label'] ?? '' }}</span>
                                    <span>{{ $sk['percent'] ?? 95 }}%</span>
                                </div>
                                <div class="kck-skill-bar__track">
                                    <div class="kck-skill-bar__fill" style="width: {{ $sk['percent'] ?? 95 }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="kck-inline-form-box">
                    <h3>Schedule a Consultation with {{ $member['name'] ?? 'Our Team' }}</h3>
                    <form class="kck-form-grid" data-kck-inquiry-form>
                        <input class="kck-input" style="border: 1px solid var(--kck-border);" type="text" name="name" placeholder="Your Name" aria-label="Your Name" required>
                        <input class="kck-input" style="border: 1px solid var(--kck-border);" type="tel" name="phone" placeholder="Phone Number" aria-label="Phone Number" required>
                        <div class="kck-full">
                            <textarea class="kck-input" style="border: 1px solid var(--kck-border);" name="message" placeholder="Tell us about your air conditioning or refrigeration project…" aria-label="Project details" required></textarea>
                        </div>
                        <div class="kck-full">
                            <button type="submit" class="kck-btn kck-btn--orange">Send Message</button>
                        </div>
                    </form>
                    <div class="kck-form-feedback" role="status" hidden></div>
                </div>
            </div>
        </div>
    </section>

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
