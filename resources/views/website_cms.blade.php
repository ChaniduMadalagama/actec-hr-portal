@extends('layouts.dispatch')

@section('title', 'Website CMS')

@section('header-actions')
<span id="cmsDirtyBadge" class="pill pill-warning" hidden>Unsaved changes</span>
<a class="button" href="/" target="_blank" rel="noopener">View live site ↗</a>
<button type="button" class="button" id="cmsResetSectionBtn">Reset section</button>
<button type="button" class="button primary" id="cmsSaveBtn">Publish changes</button>
@endsection

@section('content')
@include('dispatch.heading', [
    'heading' => 'Website content manager',
    'description' => 'Edit every page, image, service, project, technician profile, package, FAQ, and customer inquiry on kckrefandairconditioners.lk without touching code.',
])

<div class="message" id="cmsErrorBanner" role="alert" hidden></div>
<div class="panel" id="cmsSuccessBanner" style="padding: 10px 16px; margin-bottom: 14px; background: #ecfdf3; border-color: #bbf7d0; color: #166534; font-weight: 600;" role="status" hidden></div>

<dl class="metrics panel" aria-label="Website content summary">
    <div>
        <dt>Published services</dt>
        <dd id="cmsStatServices">–</dd>
        <span class="metric-sub">Catalog &amp; detail pages</span>
    </div>
    <div>
        <dt>Portfolio projects</dt>
        <dd id="cmsStatProjects">–</dd>
        <span class="metric-sub">Filterable case studies</span>
    </div>
    <div>
        <dt>Team profiles</dt>
        <dd id="cmsStatTeam">–</dd>
        <span class="metric-sub">Engineers on public site</span>
    </div>
    <div>
        <dt>Website inquiries</dt>
        <dd id="cmsStatInquiries" class="metric-accent">–</dd>
        <span class="metric-sub" id="cmsStatUpdated">Loading status…</span>
    </div>
</dl>

<div class="cms-layout">
    <nav class="panel cms-nav" id="cmsSectionTabs" role="tablist" aria-label="Website sections">
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="brand" aria-selected="true">
            <span>Brand, Topbar &amp; SEO</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="slides" aria-selected="false">
            <span>Hero Slider</span>
            <span class="pill pill-neutral" id="badgeSlides">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="about" aria-selected="false">
            <span>About &amp; Counters</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="services" aria-selected="false">
            <span>Services</span>
            <span class="pill pill-neutral" id="badgeServices">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="projects" aria-selected="false">
            <span>Projects</span>
            <span class="pill pill-neutral" id="badgeProjects">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="team" aria-selected="false">
            <span>Technician Team</span>
            <span class="pill pill-neutral" id="badgeTeam">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="why_choose" aria-selected="false">
            <span>Why Choose &amp; Skills</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="how_it_works" aria-selected="false">
            <span>How It Works</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="packages" aria-selected="false">
            <span>Pricing Plans</span>
            <span class="pill pill-neutral" id="badgePackages">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="testimonials" aria-selected="false">
            <span>Testimonials</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="faqs" aria-selected="false">
            <span>Client FAQ</span>
            <span class="pill pill-neutral" id="badgeFaqs">0</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="chrome" aria-selected="false">
            <span>Contact, Banners &amp; Footer</span>
        </button>
        <button type="button" role="tab" class="cms-tab-btn" data-cms-tab="inquiries" aria-selected="false">
            <span>Customer Inquiries</span>
            <span class="pill pill-accent" id="badgeInquiries">0</span>
        </button>
    </nav>

    <section class="panel" aria-live="polite">
        <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
            <div>
                <h2 id="cmsPanelTitle">Brand, Topbar &amp; SEO</h2>
                <p id="cmsPanelDesc">Global site identity, search metadata, phone numbers, and top announcement bar.</p>
            </div>
            <div class="actions" id="cmsPanelActions"></div>
        </div>

        <div id="cmsEditorRoot" class="cms-editor-body">
            <p class="panel-empty">Loading website content…</p>
        </div>
    </section>
</div>

<input type="file" id="cmsHiddenFileInput" accept="image/jpeg,image/png,image/webp,image/avif,image/svg+xml" hidden>
@endsection

@section('scripts')
<script src="{{ asset('dispatch/website-cms.js') }}"></script>
@endsection
