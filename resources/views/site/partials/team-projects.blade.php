@php
    $team = $site['team'] ?? [];
    $projects = $site['projects'] ?? [];
@endphp

@if(($team['is_visible'] ?? true) && !empty($team['items']))
<section class="kck-team">
    <div class="kck-container">
        <div class="kck-center-head">
            <div class="kck-eyebrow kck-eyebrow--light">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke="#ff6600" stroke-width="3"/>
                    <path d="M12 3a9 9 0 0 1 9 9" stroke="#2371ff" stroke-width="3"/>
                </svg>
                <span>{{ $team['eyebrow'] ?? 'Technician Team' }}</span>
            </div>
            <h2 class="kck-section-title kck-section-title--light">{{ $team['title'] ?? 'Our dedicated & certified field engineers' }}</h2>
        </div>

        <div class="kck-team__grid">
            @foreach($team['items'] as $member)
                <article class="kck-member">
                    <div class="kck-member__visual">
                        <div class="kck-member__initials" aria-hidden="true">{{ $member['initials'] ?? 'KC' }}</div>
                    </div>
                    <div class="kck-member__body">
                        <h3>{{ $member['name'] ?? '' }}</h3>
                        <div class="kck-member__role">{{ $member['role'] ?? '' }}</div>
                        @if(!empty($member['specialty']))
                            <div class="kck-member__spec">{{ $member['specialty'] }}</div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@if(($projects['is_visible'] ?? true) && !empty($projects['items']))
<section id="projects" class="kck-projects">
    <div class="kck-container">
        <div class="kck-section-head">
            <div>
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $projects['eyebrow'] ?? 'Recent Work' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $projects['title'] ?? 'Our Recent Projects' }}</h2>
            </div>

            @if(!empty($projects['categories']))
                <div class="kck-filters" role="group" aria-label="Filter projects by category">
                    @foreach($projects['categories'] as $catKey => $catLabel)
                        <button
                            type="button"
                            class="kck-filter-pill {{ $loop->first ? 'is-active' : '' }}"
                            data-project-filter="{{ $catKey }}"
                        >
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="kck-projects__grid">
            @foreach($projects['items'] as $project)
                <article
                    class="kck-project-card"
                    tabindex="0"
                    role="button"
                    aria-label="Inspect project {{ $project['title'] ?? '' }}"
                    data-project-category="{{ $project['category'] ?? 'installation' }}"
                    data-title="{{ $project['title'] ?? '' }}"
                    data-cat-label="{{ $project['category_label'] ?? 'Project' }}"
                    data-location="{{ $project['location'] ?? '' }}"
                    data-summary="{{ $project['summary'] ?? '' }}"
                    data-image="{{ $project['image'] ?? '/site/images/about-ac-1.svg' }}"
                >
                    <img src="{{ $project['image'] ?? '/site/images/about-ac-1.svg' }}" alt="{{ $project['title'] ?? 'HVAC project' }}" loading="lazy">
                    <div class="kck-project-card__label">
                        <span class="kck-project-card__cat">{{ $project['category_label'] ?? 'HVAC' }}</span>
                        <h3>{{ $project['title'] ?? '' }}</h3>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    <dialog id="kckProjectDialog" class="kck-dialog" aria-labelledby="kckDialogTitle">
        <img id="kckDialogImg" class="kck-dialog__img" src="" alt="">
        <div class="kck-dialog__body">
            <div class="kck-dialog__top">
                <div>
                    <span id="kckDialogCat" class="kck-project-card__cat"></span>
                    <h3 id="kckDialogTitle" style="font-size: 28px; margin-top: 4px;"></h3>
                    <p id="kckDialogLoc" style="font-size: 14px; color: var(--kck-muted); margin-top: 2px;"></p>
                </div>
                <form method="dialog">
                    <button type="submit" class="kck-filter-pill">Close</button>
                </form>
            </div>
            <p id="kckDialogSummary" style="margin-top: 14px;"></p>
        </div>
    </dialog>
</section>
@endif
