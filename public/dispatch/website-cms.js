(() => {
    const { escape, confirmAction } = Dispatch;
    const root = document.getElementById('cmsEditorRoot');
    const panelTitle = document.getElementById('cmsPanelTitle');
    const panelDesc = document.getElementById('cmsPanelDesc');
    const panelActions = document.getElementById('cmsPanelActions');
    const saveBtn = document.getElementById('cmsSaveBtn');
    const resetBtn = document.getElementById('cmsResetSectionBtn');
    const dirtyBadge = document.getElementById('cmsDirtyBadge');
    const errorBanner = document.getElementById('cmsErrorBanner');
    const successBanner = document.getElementById('cmsSuccessBanner');
    const fileInput = document.getElementById('cmsHiddenFileInput');

    let site = null;
    let inquiries = [];
    let updatedAt = null;
    let activeTab = 'brand';
    let isDirty = false;
    let pendingUploadCallback = null;

    const tabMeta = {
        brand: ['Brand, Topbar & SEO', 'Global company name, search metadata, service hours, and emergency hotlines.', ['seo', 'brand', 'topbar']],
        slides: ['Hero Slider', 'Add, reorder, or remove homepage hero slides, headlines, buttons, and background photos.', ['slides']],
        about: ['About & Counters', 'Edit the About Company collage, founder quote, and animated statistics counters.', ['about', 'stats']],
        services: ['Services Catalog & Detail Pages', 'Add, edit, or delete services. Each item powers both the homepage/catalog card and its own /services/{slug} detail page.', ['services']],
        projects: ['Projects Portfolio & Case Studies', 'Add, edit, or delete projects. Each item updates the filterable portfolio grid and its /projects/{slug} page.', ['projects']],
        team: ['Technician Team & Engineer Profiles', 'Add new technicians to the website team, upload portraits, edit biographies/skills, or remove existing profiles.', ['team']],
        why_choose: ['Why Choose Us & Company Skills', 'Edit core feature cards, Why Choose Us highlights, and percentage skill progress bars.', ['why_choose']],
        how_it_works: ['How It Works Process', 'Edit the 4-step booking and service workflow shown on About, Why Choose Us, and Services.', ['how_it_works']],
        packages: ['Pricing & Maintenance Plans', 'Add, edit, or delete residential, commercial AMC, and cold-chain service packages.', ['packages']],
        testimonials: ['Client Testimonials', 'Manage customer quotes and the testimonial section photo.', ['testimonials']],
        faqs: ['Client FAQ / Queries', 'Add, edit, or remove frequently asked questions and the consultancy callout card.', ['faqs']],
        chrome: ['Contact, Page Banners & Footer', 'Customize inner-page banner headings/photos, Free Estimate form options, bottom CTA strip, partner brands, and footer.', ['page_banners', 'estimate', 'contact_page', 'cta_strip', 'brands', 'footer']],
        inquiries: ['Customer Inquiries Inbox', 'Leads and callback requests submitted from forms across the public website.', []],
    };

    const tokenHeader = () => ({
        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
        Accept: 'application/json',
    });

    function markDirty(state = true) {
        isDirty = state;
        dirtyBadge.hidden = !state;
    }

    function showToast(msg) {
        successBanner.textContent = msg;
        successBanner.hidden = false;
        setTimeout(() => { successBanner.hidden = true; }, 4000);
    }

    function showError(msg) {
        errorBanner.textContent = msg;
        errorBanner.hidden = !msg;
    }

    function getByPath(obj, path) {
        return path.split('.').reduce((acc, part) => (acc == null ? undefined : acc[part]), obj);
    }

    function setByPath(obj, path, value) {
        const parts = path.split('.');
        let cur = obj;
        for (let i = 0; i < parts.length - 1; i++) {
            const key = /^\d+$/.test(parts[i]) ? Number(parts[i]) : parts[i];
            if (cur[key] == null) cur[key] = /^\d+$/.test(parts[i + 1]) ? [] : {};
            cur = cur[key];
        }
        const last = /^\d+$/.test(parts[parts.length - 1]) ? Number(parts[parts.length - 1]) : parts[parts.length - 1];
        cur[last] = value;
    }

    const linesToArray = text => String(text || '').split('\n').map(s => s.trim()).filter(Boolean);
    const arrayToLines = arr => Array.isArray(arr) ? arr.join('\n') : '';
    const parasToArray = text => String(text || '').split(/\n\s*\n/).map(s => s.trim()).filter(Boolean);
    const arrayToParas = arr => Array.isArray(arr) ? arr.join('\n\n') : String(arr || '');

    function textField(label, path, { full = false, type = 'text', help = '', placeholder = '' } = {}) {
        const val = getByPath(site, path) ?? '';
        return `<label class="cms-field ${full ? 'full' : ''}">${escape(label)}
            <input type="${type}" data-path="${escape(path)}" value="${escape(val)}" placeholder="${escape(placeholder)}">
            ${help ? `<small>${escape(help)}</small>` : ''}
        </label>`;
    }

    function areaField(label, path, { full = true, mode = 'text', rows = 3, help = '' } = {}) {
        const raw = getByPath(site, path);
        const val = mode === 'lines' ? arrayToLines(raw) : mode === 'paras' ? arrayToParas(raw) : (raw ?? '');
        return `<label class="cms-field ${full ? 'full' : ''}">${escape(label)}
            <textarea rows="${rows}" data-path="${escape(path)}" data-mode="${mode}">${escape(val)}</textarea>
            ${help ? `<small>${escape(help)}</small>` : ''}
        </label>`;
    }

    function toggleField(label, path) {
        const checked = getByPath(site, path) !== false;
        return `<label class="cms-toggle">
            <input type="checkbox" data-toggle-path="${escape(path)}" ${checked ? 'checked' : ''}>
            <span>${escape(label)}</span>
        </label>`;
    }

    function imageField(label, path, { full = true } = {}) {
        const val = getByPath(site, path) ?? '';
        return `<div class="cms-field ${full ? 'full' : ''}">
            <span>${escape(label)}</span>
            <div class="cms-img-control">
                <img class="cms-img-thumb" src="${escape(val || '/site/images/service-ac.svg')}" alt="Preview" onerror="this.src='/site/images/service-ac.svg'">
                <input type="text" data-path="${escape(path)}" data-img-input value="${escape(val)}" placeholder="https://... or /storage/cms/...">
                <button type="button" class="button" data-upload-for="${escape(path)}">Upload photo</button>
            </div>
        </div>`;
    }

    function updateSummaryBadges() {
        if (!site) return;
        const srvCount = (site.services?.items || []).length;
        const prjCount = (site.projects?.items || []).length;
        const teamCount = (site.team?.items || []).length;
        const slideCount = (site.slides || []).length;
        const pkgCount = (site.packages?.items || []).length;
        const faqCount = (site.faqs?.items || []).length;
        const newInq = inquiries.filter(i => i.status === 'new').length;

        document.getElementById('cmsStatServices').textContent = srvCount;
        document.getElementById('cmsStatProjects').textContent = prjCount;
        document.getElementById('cmsStatTeam').textContent = teamCount;
        document.getElementById('cmsStatInquiries').textContent = `${inquiries.length} (${newInq} new)`;
        document.getElementById('cmsStatUpdated').textContent = updatedAt
            ? `Last published ${new Date(updatedAt).toLocaleString()}`
            : 'Using default config + live cache';

        document.getElementById('badgeSlides').textContent = slideCount;
        document.getElementById('badgeServices').textContent = srvCount;
        document.getElementById('badgeProjects').textContent = prjCount;
        document.getElementById('badgeTeam').textContent = teamCount;
        document.getElementById('badgePackages').textContent = pkgCount;
        document.getElementById('badgeFaqs').textContent = faqCount;
        document.getElementById('badgeInquiries').textContent = newInq || inquiries.length;
    }

    function itemControls(listPath, index, total) {
        return `<div class="actions">
            <button type="button" class="button" data-toggle-collapse title="Collapse or expand">Toggle</button>
            <button type="button" class="button" data-move="${escape(listPath)}" data-idx="${index}" data-dir="-1" ${index === 0 ? 'disabled' : ''} aria-label="Move up">↑</button>
            <button type="button" class="button" data-move="${escape(listPath)}" data-idx="${index}" data-dir="1" ${index === total - 1 ? 'disabled' : ''} aria-label="Move down">↓</button>
            <button type="button" class="button danger-text" data-delete="${escape(listPath)}" data-idx="${index}">Delete</button>
        </div>`;
    }

    function renderTab() {
        if (!site) return;
        updateSummaryBadges();
        const [title, desc] = tabMeta[activeTab] || tabMeta.brand;
        panelTitle.textContent = title;
        panelDesc.textContent = desc;
        panelActions.innerHTML = '';
        resetBtn.hidden = activeTab === 'inquiries';

        if (activeTab === 'brand') {
            root.innerHTML = `
                <div class="cms-subhead"><h3>Brand Identity &amp; SEO</h3></div>
                <div class="cms-grid-2">
                    ${textField('Brand Short Name', 'brand.name')}
                    ${textField('Brand Subtitle', 'brand.subname')}
                    ${textField('SEO Page Title', 'seo.title', { full: true })}
                    ${areaField('SEO Meta Description', 'seo.description', { rows: 2 })}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>Top Bar, Phones &amp; Office Info</h3></div>
                <div class="cms-grid-2">
                    ${textField('Orange Promo Banner Text', 'topbar.promo_text', { full: true })}
                    ${textField('Primary Service Desk Phone', 'topbar.phone')}
                    ${textField('Phone tel: Link', 'topbar.phone_href', { placeholder: 'tel:+94112550890' })}
                    ${textField('24/7 Emergency Breakdown Phone', 'topbar.emergency_phone')}
                    ${textField('Public Email Address', 'topbar.email', { type: 'email' })}
                    ${textField('Working Hours', 'topbar.hours')}
                    ${textField('Location / Service Coverage', 'topbar.location')}
                </div>`;
            return;
        }

        if (activeTab === 'slides') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="slides">+ Add slide</button>`;
            const slides = site.slides || [];
            root.innerHTML = slides.length ? `<div class="cms-repeater">${slides.map((s, i) => `
                <div class="cms-item-card">
                    <div class="cms-item-head">
                        <strong>Slide ${i + 1}: ${escape(s.headline || 'Untitled slide')}</strong>
                        ${itemControls('slides', i, slides.length)}
                    </div>
                    <div class="cms-item-body cms-grid-2">
                        ${textField('Badge Label', `slides.${i}.video_label`)}
                        ${textField('Main Headline', `slides.${i}.headline`)}
                        ${areaField('Subheadline', `slides.${i}.subheadline`, { rows: 2 })}
                        ${textField('Primary Button Text', `slides.${i}.cta_label`)}
                        ${textField('Primary Button URL', `slides.${i}.cta_href`)}
                        ${textField('Secondary Button Text', `slides.${i}.secondary_label`)}
                        ${textField('Secondary Button URL', `slides.${i}.secondary_href`)}
                        ${imageField('Hero Background Photo', `slides.${i}.image`)}
                    </div>
                </div>`).join('')}</div>` : '<p class="panel-empty">No hero slides. Click "+ Add slide" to create one.</p>';
            return;
        }

        if (activeTab === 'about') {
            const stats = site.stats?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>About Company Section</h3>
                    ${toggleField('Show About section on homepage', 'about.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow Label', 'about.eyebrow')}
                    ${textField('Section Heading', 'about.title')}
                    ${areaField('Description', 'about.description', { rows: 3 })}
                    ${textField('Highlighted Quote', 'about.quote', { full: true })}
                    ${textField('Founder / Lead Name', 'about.leader_name')}
                    ${textField('Founder / Lead Title', 'about.leader_role')}
                    ${textField('Floating Badge Number', 'about.badge_number')}
                    ${textField('Floating Badge Label', 'about.badge_label')}
                    ${textField('Button Text', 'about.cta_label')}
                    ${textField('Button URL', 'about.cta_href')}
                    ${imageField('Main Collage Photo', 'about.image_main')}
                    ${imageField('Secondary Collage Photo', 'about.image_secondary')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead">
                    <h3>Statistics Counters</h3>
                    <div class="actions">
                        ${toggleField('Show Counters', 'stats.is_visible')}
                        <button type="button" class="button" data-add="stats.items">+ Add counter</button>
                    </div>
                </div>
                <div class="cms-repeater">${stats.map((st, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>${escape(String(st.number ?? ''))}${escape(st.suffix || '')} — ${escape(st.label || 'Counter')}</strong>
                            ${itemControls('stats.items', i, stats.length)}
                        </div>
                        <div class="cms-item-body cms-grid-3">
                            ${textField('Number', `stats.items.${i}.number`, { type: 'number' })}
                            ${textField('Suffix (+, %, /7)', `stats.items.${i}.suffix`)}
                            ${textField('Material Icon Name', `stats.items.${i}.icon`, { help: 'e.g. engineering, task_alt, support_agent' })}
                            ${textField('Label', `stats.items.${i}.label`, { full: true })}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'services') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="services.items">+ Add service</button>`;
            const items = site.services?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Services Section Settings</h3>
                    ${toggleField('Show on homepage', 'services.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'services.eyebrow')}
                    ${textField('Section Heading', 'services.title')}
                    ${textField('Mid-Page Dark Statement Banner', 'services.statement_banner', { full: true })}
                    ${textField('Sidebar Brochures Note', 'services.brochures_text', { full: true })}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>All Services (${items.length})</h3></div>
                <div class="cms-repeater">${items.map((srv, i) => `
                    <div class="cms-item-card ${i > 0 ? 'is-collapsed' : ''}">
                        <div class="cms-item-head">
                            <strong>${i + 1}. ${escape(srv.title || 'New Service')} <span class="secondary" style="display:inline; font-weight:400;">(/services/${escape(srv.slug || 'auto')})</span></strong>
                            ${itemControls('services.items', i, items.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Full Service Title', `services.items.${i}.title`)}
                            ${textField('Short Tab Title', `services.items.${i}.short_title`)}
                            ${textField('URL Slug', `services.items.${i}.slug`, { help: 'Auto-generated from title if left blank' })}
                            ${textField('Material Icon Name', `services.items.${i}.icon`, { help: 'e.g. ac_unit, build_circle, air, kitchen' })}
                            ${areaField('Card Summary', `services.items.${i}.summary`, { rows: 2 })}
                            ${areaField('Detail Page Overview Paragraphs (separate paragraphs with a blank line)', `services.items.${i}.overview_paragraphs`, { mode: 'paras', rows: 5 })}
                            ${areaField('Technical Scope Checklist Bullets (one bullet per line)', `services.items.${i}.bullets`, { mode: 'lines', rows: 4 })}
                            ${imageField('Main Service Photo', `services.items.${i}.image`)}
                            ${imageField('Detail Gallery Photo 1', `services.items.${i}.gallery.0`)}
                            ${imageField('Detail Gallery Photo 2', `services.items.${i}.gallery.1`)}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'projects') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="projects.items">+ Add project</button>`;
            const items = site.projects?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Portfolio Settings &amp; Emergency Band</h3>
                    ${toggleField('Show on homepage', 'projects.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'projects.eyebrow')}
                    ${textField('Heading', 'projects.title')}
                    ${textField('Site Survey Banner Heading', 'projects.survey_title')}
                    ${textField('Site Survey Button Text', 'projects.survey_cta')}
                    ${textField('Site Survey Banner Text', 'projects.survey_text', { full: true })}
                    ${textField('Emergency Split Heading', 'projects.emergency_title')}
                    ${textField('Emergency Split Text', 'projects.emergency_text')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>Portfolio Projects (${items.length})</h3></div>
                <div class="cms-repeater">${items.map((p, i) => `
                    <div class="cms-item-card ${i > 0 ? 'is-collapsed' : ''}">
                        <div class="cms-item-head">
                            <strong>${i + 1}. ${escape(p.title || 'New Project')} <span class="pill pill-neutral">${escape(p.category_label || p.category || '')}</span></strong>
                            ${itemControls('projects.items', i, items.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Project Title', `projects.items.${i}.title`)}
                            ${textField('URL Slug', `projects.items.${i}.slug`)}
                            <label class="cms-field">Filter Category
                                <select data-path="projects.items.${i}.category">
                                    ${['installation', 'repair', 'refrigeration'].map(cat => `<option value="${cat}" ${p.category === cat ? 'selected' : ''}>${cat}</option>`).join('')}
                                </select>
                            </label>
                            ${textField('Category Badge Label', `projects.items.${i}.category_label`, { placeholder: 'Installation / Repair / Refrigeration' })}
                            ${textField('Client / Facility Name', `projects.items.${i}.client`)}
                            ${textField('Location', `projects.items.${i}.location`)}
                            ${textField('Completion Date', `projects.items.${i}.date`)}
                            ${textField('System Scope (Orange Meta Box)', `projects.items.${i}.scope_value`)}
                            ${textField('Client Rating / Feedback Badge', `projects.items.${i}.feedback`, { full: true })}
                            ${areaField('Short Summary', `projects.items.${i}.summary`, { rows: 2 })}
                            ${areaField('Full Project Description (separate paragraphs with a blank line)', `projects.items.${i}.description`, { mode: 'paras', rows: 4 })}
                            ${areaField('Challenge of Project Intro', `projects.items.${i}.challenge_text`, { rows: 2 })}
                            ${areaField('Challenge Execution Bullets (one per line)', `projects.items.${i}.challenge_bullets`, { mode: 'lines', rows: 4 })}
                            ${areaField('Benefits & Results Summary', `projects.items.${i}.benefit_text`, { rows: 2 })}
                            ${areaField('Measured Result Cards (one per line)', `projects.items.${i}.benefit_bullets`, { mode: 'lines', rows: 3 })}
                            ${imageField('Primary Project Photo', `projects.items.${i}.image`)}
                            ${imageField('Secondary Execution Photo', `projects.items.${i}.secondary_image`)}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'team') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="team.items">+ Add team member</button>`;
            const items = site.team?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Technician Team Section</h3>
                    ${toggleField('Show on homepage', 'team.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'team.eyebrow')}
                    ${textField('Section Heading', 'team.title')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>Team Members (${items.length})</h3></div>
                <div class="cms-repeater">${items.map((m, i) => {
                    const skillsText = (m.skills || []).map(s => `${s.label} | ${s.percent}`).join('\n');
                    return `
                    <div class="cms-item-card ${i > 0 ? 'is-collapsed' : ''}">
                        <div class="cms-item-head">
                            <strong>${escape(m.name || 'New Technician')} — <span class="secondary" style="display:inline; font-weight:400;">${escape(m.role || '')}</span></strong>
                            ${itemControls('team.items', i, items.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Full Name', `team.items.${i}.name`)}
                            ${textField('URL Slug', `team.items.${i}.slug`)}
                            ${textField('Role / Job Title', `team.items.${i}.role`)}
                            ${textField('Technical Specialty', `team.items.${i}.specialty`)}
                            ${textField('Experience Badge', `team.items.${i}.experience`, { placeholder: '12+ Years Experience' })}
                            ${textField('Fallback Initials', `team.items.${i}.initials`)}
                            ${textField('Direct Phone', `team.items.${i}.phone`)}
                            ${textField('Direct Email', `team.items.${i}.email`)}
                            ${imageField('Portrait Photo', `team.items.${i}.image`)}
                            ${areaField('Biography Paragraphs (separate paragraphs with a blank line)', `team.items.${i}.bio`, { mode: 'paras', rows: 4 })}
                            ${areaField('Qualifications Summary', `team.items.${i}.qualifications`, { rows: 2 })}
                            <label class="cms-field full">Competency Skill Bars (one per line: Skill Name | Percentage)
                                <textarea rows="4" data-skills-path="team.items.${i}.skills">${escape(skillsText)}</textarea>
                            </label>
                        </div>
                    </div>`;
                }).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'why_choose') {
            const items = site.why_choose?.items || [];
            const cores = site.why_choose?.core_features || [];
            const barsText = (site.why_choose?.company_skills?.bars || []).map(b => `${b.label} | ${b.percent}`).join('\n');
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Why Choose Us Section</h3>
                    ${toggleField('Show on homepage', 'why_choose.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'why_choose.eyebrow')}
                    ${textField('Heading', 'why_choose.title')}
                    ${areaField('Description', 'why_choose.description', { rows: 2 })}
                    ${imageField('Feature Photo', 'why_choose.image')}
                </div>
                <div class="cms-subhead">
                    <h3>Highlight Points (${items.length})</h3>
                    <button type="button" class="button" data-add="why_choose.items">+ Add highlight</button>
                </div>
                <div class="cms-repeater">${items.map((it, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>${escape(it.title || 'Highlight')}</strong>
                            ${itemControls('why_choose.items', i, items.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Title', `why_choose.items.${i}.title`)}
                            ${textField('Material Icon', `why_choose.items.${i}.icon`)}
                            ${areaField('Description', `why_choose.items.${i}.description`, { rows: 2 })}
                        </div>
                    </div>`).join('')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead">
                    <h3>Why Choose Us Page — Core Features Grid (${cores.length})</h3>
                    <button type="button" class="button" data-add="why_choose.core_features">+ Add core card</button>
                </div>
                <div class="cms-grid-2">
                    ${textField('Core Features Eyebrow', 'why_choose.core_eyebrow')}
                    ${textField('Core Features Heading', 'why_choose.core_title')}
                </div>
                <div class="cms-repeater">${cores.map((c, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>${escape(c.title || 'Core Feature')}</strong>
                            ${itemControls('why_choose.core_features', i, cores.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Title', `why_choose.core_features.${i}.title`)}
                            ${textField('Material Icon', `why_choose.core_features.${i}.icon`)}
                            ${areaField('Description', `why_choose.core_features.${i}.description`, { rows: 2 })}
                        </div>
                    </div>`).join('')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>Company Skill Progress Bars</h3></div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'why_choose.company_skills.eyebrow')}
                    ${textField('Heading', 'why_choose.company_skills.title')}
                    ${areaField('Description', 'why_choose.company_skills.description', { rows: 2 })}
                    ${imageField('Skills Photo', 'why_choose.company_skills.image')}
                    <label class="cms-field full">Skill Bars (one per line: Metric Label | Percentage)
                        <textarea rows="3" data-skills-path="why_choose.company_skills.bars">${escape(barsText)}</textarea>
                    </label>
                </div>`;
            return;
        }

        if (activeTab === 'how_it_works') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="how_it_works.items">+ Add step</button>`;
            const steps = site.how_it_works?.items || [];
            root.innerHTML = `
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'how_it_works.eyebrow')}
                    ${textField('Heading', 'how_it_works.title')}
                </div>
                <div class="cms-repeater">${steps.map((st, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>Step ${escape(st.step || String(i + 1))}: ${escape(st.title || '')}</strong>
                            ${itemControls('how_it_works.items', i, steps.length)}
                        </div>
                        <div class="cms-item-body cms-grid-3">
                            ${textField('Step Badge', `how_it_works.items.${i}.step`)}
                            ${textField('Material Icon', `how_it_works.items.${i}.icon`)}
                            ${textField('Step Title', `how_it_works.items.${i}.title`)}
                            ${areaField('Description', `how_it_works.items.${i}.description`, { rows: 2 })}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'packages') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="packages.items">+ Add package</button>`;
            const pkgs = site.packages?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Maintenance &amp; Pricing Packages</h3>
                    ${toggleField('Show on homepage', 'packages.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'packages.eyebrow')}
                    ${textField('Heading', 'packages.title')}
                </div>
                <div class="cms-repeater">${pkgs.map((pk, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>${escape(pk.name || 'Package')} — ${escape(pk.price || '')}</strong>
                            ${itemControls('packages.items', i, pkgs.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Plan Name', `packages.items.${i}.name`)}
                            ${textField('Price Text', `packages.items.${i}.price`, { placeholder: 'LKR 14,900' })}
                            ${textField('Billing Unit', `packages.items.${i}.unit`, { placeholder: 'Per Unit / Year' })}
                            <div style="display:flex; align-items:end; padding-bottom:8px;">
                                ${toggleField('Highlight as "Most Popular"', `packages.items.${i}.featured`)}
                            </div>
                            ${areaField('Included Features (one per line)', `packages.items.${i}.features`, { mode: 'lines', rows: 4 })}
                            ${textField('Button Text', `packages.items.${i}.cta_label`)}
                            ${textField('Button URL', `packages.items.${i}.cta_href`)}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'testimonials') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="testimonials.items">+ Add testimonial</button>`;
            const items = site.testimonials?.items || [];
            root.innerHTML = `
                <div class="cms-subhead">
                    <h3>Client Testimonials</h3>
                    ${toggleField('Show on homepage', 'testimonials.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'testimonials.eyebrow')}
                    ${textField('Heading', 'testimonials.title')}
                    ${imageField('Side Feature Photo', 'testimonials.image')}
                </div>
                <div class="cms-repeater">${items.map((rv, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>${escape(rv.author || 'Client Review')}</strong>
                            ${itemControls('testimonials.items', i, items.length)}
                        </div>
                        <div class="cms-item-body cms-grid-2">
                            ${textField('Client Name', `testimonials.items.${i}.author`)}
                            ${textField('Role / Company / Location', `testimonials.items.${i}.role`)}
                            ${areaField('Client Quote', `testimonials.items.${i}.quote`, { rows: 3 })}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'faqs') {
            panelActions.innerHTML = `<button type="button" class="button primary" data-add="faqs.items">+ Add FAQ</button>`;
            const items = site.faqs?.items || [];
            root.innerHTML = `
                <div class="cms-grid-2">
                    ${textField('Eyebrow', 'faqs.eyebrow')}
                    ${textField('Heading', 'faqs.title')}
                    ${textField('Sidebar Consultancy Title', 'faqs.consult_title')}
                    ${textField('Sidebar Consultancy Text', 'faqs.consult_text')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-repeater">${items.map((fq, i) => `
                    <div class="cms-item-card">
                        <div class="cms-item-head">
                            <strong>Q${i + 1}: ${escape(fq.question || 'Question')}</strong>
                            ${itemControls('faqs.items', i, items.length)}
                        </div>
                        <div class="cms-item-body">
                            ${textField('Question', `faqs.items.${i}.question`, { full: true })}
                            ${areaField('Answer', `faqs.items.${i}.answer`, { rows: 3 })}
                        </div>
                    </div>`).join('')}
                </div>`;
            return;
        }

        if (activeTab === 'chrome') {
            const quickLinksText = (site.footer?.quick_links || []).map(l => `${l.label} | ${l.href}`).join('\n');
            root.innerHTML = `
                <div class="cms-subhead"><h3>Inner-Page Hero Banners</h3></div>
                <div class="cms-grid-2">
                    ${imageField('Default Inner-Page Banner Photo', 'page_banners.default_image')}
                    ${textField('About Page Banner Heading', 'page_banners.about')}
                    ${textField('Why Choose Banner Heading', 'page_banners.why_choose')}
                    ${textField('Services Banner Heading', 'page_banners.services')}
                    ${textField('Projects Banner Heading', 'page_banners.projects')}
                    ${textField('Technicians Banner Heading', 'page_banners.team')}
                    ${textField('Pricing Banner Heading', 'page_banners.pricing')}
                    ${textField('FAQ Banner Heading', 'page_banners.faq')}
                    ${textField('Contact Banner Heading', 'page_banners.contact')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead">
                    <h3>Experience &amp; Free Estimate Section</h3>
                    ${toggleField('Show on homepage', 'estimate.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${textField('Years Watermark (e.g. 15+)', 'estimate.years')}
                    ${textField('Experience Heading', 'estimate.experience_title')}
                    ${areaField('Experience Paragraph', 'estimate.experience_text', { rows: 2 })}
                    ${areaField('Trust Checkpoints (one per line)', 'estimate.highlights', { mode: 'lines', rows: 3 })}
                    ${textField('Orange Form Heading', 'estimate.form_title')}
                    ${textField('Orange Form Subtitle', 'estimate.form_subtitle')}
                    ${areaField('Service Dropdown Options (one per line)', 'estimate.service_options', { mode: 'lines', rows: 4 })}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead"><h3>Contact Us Page &amp; Shared Bottom CTA Strip</h3></div>
                <div class="cms-grid-2">
                    ${textField('Contact Eyebrow', 'contact_page.eyebrow')}
                    ${textField('Contact Form Heading', 'contact_page.title')}
                    ${imageField('Support Specialist Photo', 'contact_page.support_image')}
                    ${areaField('Contact Subject Options (one per line)', 'contact_page.subjects', { mode: 'lines', rows: 4 })}
                    ${textField('Bottom CTA Strip Heading', 'cta_strip.title')}
                    ${textField('Bottom CTA Strip Subtitle', 'cta_strip.subtitle')}
                    ${textField('Bottom CTA Button Text', 'cta_strip.button_label')}
                    ${textField('Bottom CTA Button URL', 'cta_strip.button_href')}
                </div>
                <hr class="cms-section-divider">
                <div class="cms-subhead">
                    <h3>Supported HVAC Brands &amp; Footer</h3>
                    ${toggleField('Show Brand Strip', 'brands.is_visible')}
                </div>
                <div class="cms-grid-2">
                    ${areaField('Brand Names (one per line)', 'brands.items', { mode: 'lines', rows: 4 })}
                    ${areaField('Footer About Summary', 'footer.about_text', { rows: 2 })}
                    ${textField('Footer Callback Heading', 'footer.callback_title')}
                    ${textField('Footer Callback Text', 'footer.callback_text')}
                    <label class="cms-field full">Footer Quick Links (one per line: Label | /url)
                        <textarea rows="5" data-links-path="footer.quick_links">${escape(quickLinksText)}</textarea>
                    </label>
                    ${textField('Copyright Line', 'footer.copyright', { full: true })}
                </div>`;
            return;
        }

        if (activeTab === 'inquiries') {
            if (!inquiries.length) {
                root.innerHTML = '<p class="panel-empty">No website customer inquiries received yet. Submit any form on the public website to test it live.</p>';
                return;
            }
            root.innerHTML = `
                <div class="table-scroll" tabindex="0" role="region" aria-label="Website inquiries">
                    <table style="min-width: 720px;">
                        <thead>
                            <tr>
                                <th scope="col">Received (SL)</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Service / Subject</th>
                                <th scope="col">Message</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="num-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${inquiries.map(inq => {
                                const pill = inq.status === 'new'
                                    ? '<span class="pill pill-accent">New</span>'
                                    : inq.status === 'contacted'
                                        ? '<span class="pill pill-warning">Contacted</span>'
                                        : '<span class="pill pill-success">Closed</span>';
                                return `<tr>
                                    <td class="nowrap">${escape(inq.created_at || '')}<span class="secondary">${escape(inq.source_page || '/')}</span></td>
                                    <td><strong>${escape(inq.name || 'Visitor')}</strong>
                                        <span class="secondary">${escape([inq.phone, inq.email].filter(Boolean).join(' · ') || '—')}</span>
                                    </td>
                                    <td><strong>${escape(inq.subject || 'Inquiry')}</strong></td>
                                    <td style="max-width: 280px;">${escape(inq.message || '—')}</td>
                                    <td>${pill}</td>
                                    <td class="num-col">
                                        <div class="actions" style="justify-content: flex-end;">
                                            ${inq.status !== 'contacted' ? `<button type="button" class="button" data-inq-status="contacted" data-inq-id="${escape(inq.id)}">Contacted</button>` : ''}
                                            ${inq.status !== 'closed' ? `<button type="button" class="button" data-inq-status="closed" data-inq-id="${escape(inq.id)}">Close</button>` : ''}
                                            <button type="button" class="button danger-text" data-inq-del="${escape(inq.id)}">Delete</button>
                                        </div>
                                    </td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>
                </div>`;
        }
    }

    const blankTemplates = {
        slides: () => ({
            video_label: '24/7 Dispatch',
            headline: 'NEW COOLING & REFRIGERATION OFFER',
            subheadline: 'Certified technicians and genuine spare parts across Sri Lanka.',
            cta_label: 'Book Service',
            cta_href: '/contact',
            secondary_label: 'Our Services',
            secondary_href: '/services',
            image: '/site/images/hero-hvac.svg',
        }),
        'stats.items': () => ({ number: 100, suffix: '+', label: 'New Metric', icon: 'verified' }),
        'services.items': () => ({
            slug: '',
            short_title: 'New Service',
            title: 'New HVAC / Refrigeration Service',
            icon: 'ac_unit',
            summary: 'Short overview shown on the services grid and homepage.',
            overview_paragraphs: ['Detailed technical explanation of this service and how KCK executes it.'],
            bullets: ['Certified diagnostic check', '90-day workmanship warranty'],
            image: '/site/images/service-ac.svg',
            gallery: ['/site/images/about-ac-1.svg', '/site/images/about-ac-2.svg'],
            cta_label: 'Service Details',
            cta_href: '/services',
        }),
        'projects.items': () => ({
            slug: '',
            title: 'New HVAC / Cold-Room Project',
            category: 'installation',
            category_label: 'Installation',
            location: 'Colombo, Sri Lanka',
            client: 'Commercial Client',
            date: '2026',
            feedback: '5.0 ★ Verified Client',
            scope_value: 'Turnkey System',
            summary: 'Brief summary of the completed installation or repair.',
            description: ['Full case-study description of the project scope and engineering outcome.'],
            challenge_text: 'Key site constraints and how our engineering crew solved them.',
            challenge_bullets: ['Pressure tested & vacuum commissioned', 'Completed on schedule'],
            benefit_text: 'Measured energy savings and cooling reliability achieved.',
            benefit_bullets: ['Lower monthly kWh draw', 'Covered under KCK AMC'],
            image: '/site/images/about-ac-1.svg',
            secondary_image: '/site/images/about-ac-2.svg',
        }),
        'team.items': () => ({
            slug: '',
            name: 'New Engineer Name',
            role: 'Senior HVAC Technician',
            specialty: 'Inverter AC & Refrigeration',
            initials: 'KC',
            experience: '8+ Years Experience',
            email: 'info@kckrefandairconditioners.lk',
            phone: '+94 11 255 0890',
            image: '/site/images/why-choose-tech.svg',
            bio: ['Experienced KCK field engineer specializing in precision diagnostics and clean installations.'],
            qualifications: 'NVQ Certified Refrigeration & Air Conditioning Specialist.',
            skills: [
                { label: 'Inverter Diagnostics', percent: 95 },
                { label: 'Installation Quality', percent: 96 },
            ],
        }),
        'why_choose.items': () => ({ icon: 'verified', title: 'New Highlight', description: 'Why customers trust KCK.' }),
        'why_choose.core_features': () => ({ icon: 'thumb_up', title: 'New Core Feature', description: 'Key operational advantage.' }),
        'how_it_works.items': () => ({ step: '05', icon: 'verified', title: 'New Process Step', description: 'What happens at this stage.' }),
        'packages.items': () => ({
            name: 'New Service Package',
            price: 'LKR 7,500',
            unit: 'Per Unit',
            featured: false,
            features: ['Full coil & filter wash', 'Pressure & amp check'],
            cta_label: 'Get Started',
            cta_href: '/contact',
        }),
        'testimonials.items': () => ({
            quote: 'Fast, clean, and reliable AC repair service!',
            author: 'Client Name',
            role: 'Colombo, Sri Lanka',
            rating: 5,
        }),
        'faqs.items': () => ({
            question: 'New customer question?',
            answer: 'Clear, helpful answer from KCK engineering.',
        }),
    };

    // Live Form Input Synchronization into `site` state
    root.addEventListener('input', event => {
        const target = event.target;
        if (target.dataset.path) {
            let val = target.value;
            if (target.dataset.mode === 'lines') val = linesToArray(val);
            else if (target.dataset.mode === 'paras') val = parasToArray(val);
            else if (target.type === 'number') val = Number(val || 0);
            setByPath(site, target.dataset.path, val);
            if (target.hasAttribute('data-img-input')) {
                const thumb = target.parentElement?.querySelector('.cms-img-thumb');
                if (thumb) thumb.src = target.value || '/site/images/service-ac.svg';
            }
            markDirty(true);
        } else if (target.dataset.skillsPath) {
            const parsed = linesToArray(target.value).map(line => {
                const [label, pct] = line.split('|').map(s => (s || '').trim());
                return { label: label || 'Skill', percent: Math.min(100, Math.max(0, Number(pct) || 90)) };
            });
            setByPath(site, target.dataset.skillsPath, parsed);
            markDirty(true);
        } else if (target.dataset.linksPath) {
            const parsed = linesToArray(target.value).map(line => {
                const [label, href] = line.split('|').map(s => (s || '').trim());
                return { label: label || 'Link', href: href || '/' };
            });
            setByPath(site, target.dataset.linksPath, parsed);
            markDirty(true);
        }
    });

    root.addEventListener('change', event => {
        const target = event.target;
        if (target.dataset.togglePath) {
            setByPath(site, target.dataset.togglePath, target.checked);
            markDirty(true);
        } else if (target.tagName === 'SELECT' && target.dataset.path) {
            setByPath(site, target.dataset.path, target.value);
            markDirty(true);
        }
    });

    // Add / Move / Delete / Upload / Collapse / Inquiry Actions
    document.addEventListener('click', async event => {
        const tabBtn = event.target.closest('[data-cms-tab]');
        if (tabBtn) {
            activeTab = tabBtn.dataset.cmsTab;
            document.querySelectorAll('[data-cms-tab]').forEach(b => {
                b.setAttribute('aria-selected', String(b === tabBtn));
            });
            renderTab();
            return;
        }

        const addBtn = event.target.closest('[data-add]');
        if (addBtn && site) {
            const path = addBtn.dataset.add;
            const list = getByPath(site, path) || [];
            const factory = blankTemplates[path];
            if (factory) {
                list.unshift(factory());
                setByPath(site, path, list);
                markDirty(true);
                renderTab();
            }
            return;
        }

        const collapseBtn = event.target.closest('[data-toggle-collapse]');
        if (collapseBtn) {
            collapseBtn.closest('.cms-item-card')?.classList.toggle('is-collapsed');
            return;
        }

        const moveBtn = event.target.closest('[data-move]');
        if (moveBtn && site) {
            const path = moveBtn.dataset.move;
            const idx = Number(moveBtn.dataset.idx);
            const dir = Number(moveBtn.dataset.dir);
            const list = [...(getByPath(site, path) || [])];
            const swapIdx = idx + dir;
            if (swapIdx >= 0 && swapIdx < list.length) {
                [list[idx], list[swapIdx]] = [list[swapIdx], list[idx]];
                setByPath(site, path, list);
                markDirty(true);
                renderTab();
            }
            return;
        }

        const delBtn = event.target.closest('[data-delete]');
        if (delBtn && site) {
            const path = delBtn.dataset.delete;
            const idx = Number(delBtn.dataset.idx);
            const list = [...(getByPath(site, path) || [])];
            const item = list[idx];
            const label = item?.title || item?.name || item?.headline || item?.question || `Item #${idx + 1}`;
            const ok = await confirmAction({
                title: 'Remove item from website?',
                message: `"${label}" will be removed when you click Publish changes.`,
                label: 'Remove item',
                danger: true,
            });
            if (!ok) return;
            list.splice(idx, 1);
            setByPath(site, path, list);
            markDirty(true);
            renderTab();
            return;
        }

        const uploadBtn = event.target.closest('[data-upload-for]');
        if (uploadBtn) {
            const path = uploadBtn.dataset.uploadFor;
            pendingUploadCallback = async file => {
                uploadBtn.disabled = true;
                uploadBtn.textContent = 'Uploading…';
                showError('');
                try {
                    const fd = new FormData();
                    fd.append('image', file);
                    const res = await fetch('/api/v1/admin/cms/upload', {
                        method: 'POST',
                        headers: tokenHeader(),
                        body: fd,
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Image upload failed');
                    setByPath(site, path, data.url);
                    markDirty(true);
                    renderTab();
                    showToast('Photo uploaded. Click "Publish changes" to make it live.');
                } catch (err) {
                    showError(err.message);
                } finally {
                    uploadBtn.disabled = false;
                    uploadBtn.textContent = 'Upload photo';
                }
            };
            fileInput.value = '';
            fileInput.click();
            return;
        }

        const inqStatusBtn = event.target.closest('[data-inq-status]');
        if (inqStatusBtn) {
            const id = inqStatusBtn.dataset.inqId;
            const status = inqStatusBtn.dataset.inqStatus;
            const res = await fetch(`/api/v1/admin/cms/inquiries/${encodeURIComponent(id)}`, {
                method: 'PATCH',
                headers: { ...tokenHeader(), 'Content-Type': 'application/json' },
                body: JSON.stringify({ status }),
            });
            if (res.ok) {
                const target = inquiries.find(i => i.id === id);
                if (target) target.status = status;
                renderTab();
            }
            return;
        }

        const inqDelBtn = event.target.closest('[data-inq-del]');
        if (inqDelBtn) {
            const id = inqDelBtn.dataset.inqDel;
            const ok = await confirmAction({
                title: 'Delete inquiry?',
                message: 'This customer inquiry will be permanently removed.',
                label: 'Delete',
                danger: true,
            });
            if (!ok) return;
            const res = await fetch(`/api/v1/admin/cms/inquiries/${encodeURIComponent(id)}`, {
                method: 'DELETE',
                headers: tokenHeader(),
            });
            if (res.ok) {
                inquiries = inquiries.filter(i => i.id !== id);
                renderTab();
            }
        }
    });

    fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (file && pendingUploadCallback) {
            pendingUploadCallback(file);
            pendingUploadCallback = null;
        }
    });

    saveBtn.addEventListener('click', async () => {
        if (!site || saveBtn.disabled) return;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Publishing…';
        showError('');
        try {
            const res = await fetch('/api/v1/admin/cms/content', {
                method: 'PUT',
                headers: { ...tokenHeader(), 'Content-Type': 'application/json' },
                body: JSON.stringify({ content: site }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Could not publish website changes.');
            site = data.content;
            updatedAt = data.updatedAt;
            markDirty(false);
            renderTab();
            showToast('Published! All changes are now live on the public website.');
        } catch (err) {
            showError(err.message);
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Publish changes';
        }
    });

    resetBtn.addEventListener('click', async () => {
        const sections = tabMeta[activeTab]?.[2] || [];
        if (!sections.length) return;
        const ok = await confirmAction({
            title: `Reset "${tabMeta[activeTab][0]}" to defaults?`,
            message: 'Any custom edits in this tab will revert to the default KCK template content.',
            label: 'Reset section',
            danger: true,
        });
        if (!ok) return;
        resetBtn.disabled = true;
        showError('');
        try {
            let latest = null;
            for (const sec of sections) {
                const res = await fetch('/api/v1/admin/cms/reset', {
                    method: 'POST',
                    headers: { ...tokenHeader(), 'Content-Type': 'application/json' },
                    body: JSON.stringify({ section: sec }),
                });
                latest = await res.json();
                if (!res.ok) throw new Error(latest.message || 'Reset failed');
            }
            if (latest) {
                site = latest.content;
                updatedAt = latest.updatedAt;
                markDirty(false);
                renderTab();
                showToast('Section reset to factory defaults.');
            }
        } catch (err) {
            showError(err.message);
        } finally {
            resetBtn.disabled = false;
        }
    });

    async function loadCms() {
        showError('');
        try {
            const res = await fetch('/api/v1/admin/cms/content', { headers: tokenHeader() });
            if (!res.ok) throw new Error(`Could not load CMS data (${res.status})`);
            const data = await res.json();
            site = data.content;
            inquiries = data.inquiries || [];
            updatedAt = data.updatedAt;
            markDirty(false);
            renderTab();
        } catch (err) {
            showError(err.message || 'Failed to load website content.');
            root.innerHTML = '<p class="panel-empty">Could not load Website CMS. Sign in as an administrator and retry.</p>';
        }
    }

    loadCms();
})();
