/* KCK Ref & Air Conditioners — Public Site Interactions & Live Inquiry Submission */
(() => {
    // 1. Mobile Navigation Toggle
    const menuBtn = document.getElementById('kckMenuToggle');
    const nav = document.getElementById('kckPrimaryNav');
    if (menuBtn && nav) {
        menuBtn.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            menuBtn.setAttribute('aria-expanded', String(open));
        });
        nav.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                nav.classList.remove('is-open');
                menuBtn.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // 2. Hero Slider
    const heroSlides = Array.from(document.querySelectorAll('[data-hero-slide]'));
    const heroPrev = document.getElementById('kckHeroPrev');
    const heroNext = document.getElementById('kckHeroNext');
    let heroIdx = 0;

    function showHero(index) {
        if (!heroSlides.length) return;
        heroIdx = (index + heroSlides.length) % heroSlides.length;
        heroSlides.forEach((slide, i) => {
            slide.classList.toggle('is-active', i === heroIdx);
        });
    }

    if (heroSlides.length > 1) {
        heroPrev?.addEventListener('click', () => showHero(heroIdx - 1));
        heroNext?.addEventListener('click', () => showHero(heroIdx + 1));
        setInterval(() => {
            if (!document.hidden) showHero(heroIdx + 1);
        }, 7500);
    }

    // 3. Animated Stats Counters (IntersectionObserver)
    const counters = document.querySelectorAll('[data-counter-target]');
    if (counters.length && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = Number(el.dataset.counterTarget || 0);
                const suffix = el.dataset.counterSuffix || '';
                const start = performance.now();
                const duration = 1000;

                function tick(now) {
                    const progress = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = `${Math.round(target * eased)}${suffix}`;
                    if (progress < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                obs.unobserve(el);
            });
        }, { threshold: 0.3 });
        counters.forEach(el => observer.observe(el));
    }

    // 4. Featured Services 2x2 Interactive Tabs
    const serviceTabs = Array.from(document.querySelectorAll('[data-service-tab]'));
    const serviceImg = document.getElementById('kckServiceImg');
    const serviceTitle = document.getElementById('kckServiceTitle');
    const serviceSummary = document.getElementById('kckServiceSummary');
    const serviceBullets = document.getElementById('kckServiceBullets');
    const serviceCta = document.getElementById('kckServiceCta');

    serviceTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            serviceTabs.forEach(t => {
                t.classList.toggle('is-active', t === tab);
                t.setAttribute('aria-selected', String(t === tab));
            });
            if (serviceImg && tab.dataset.image) {
                serviceImg.src = tab.dataset.image;
                serviceImg.alt = tab.dataset.title || 'Service illustration';
            }
            if (serviceTitle) serviceTitle.textContent = tab.dataset.title || '';
            if (serviceSummary) serviceSummary.textContent = tab.dataset.summary || '';
            if (serviceCta) {
                serviceCta.textContent = `${tab.dataset.ctaLabel || 'Service Details'} →`;
                serviceCta.setAttribute('href', tab.dataset.ctaHref || '/services');
            }
            if (serviceBullets && tab.dataset.bullets) {
                try {
                    const bullets = JSON.parse(tab.dataset.bullets);
                    serviceBullets.replaceChildren(...bullets.map(text => {
                        const li = document.createElement('li');
                        const icon = document.createElement('span');
                        icon.className = 'material-symbols-outlined';
                        icon.setAttribute('aria-hidden', 'true');
                        icon.textContent = 'check_circle';
                        const span = document.createElement('span');
                        span.textContent = text;
                        li.append(icon, span);
                        return li;
                    }));
                } catch (_) {}
            }
        });
    });

    // 5. Recent Projects Filter
    const filterBtns = Array.from(document.querySelectorAll('[data-project-filter]'));
    const projectCards = Array.from(document.querySelectorAll('[data-project-category]'));
    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const cat = btn.dataset.projectFilter;
            filterBtns.forEach(b => b.classList.toggle('is-active', b === btn));
            projectCards.forEach(card => {
                card.hidden = cat !== 'all' && card.dataset.projectCategory !== cat;
            });
        });
    });

    // 6. Testimonials Carousel
    const reviewSlides = Array.from(document.querySelectorAll('[data-review-slide]'));
    let reviewIdx = 0;
    function showReview(index) {
        if (!reviewSlides.length) return;
        reviewIdx = (index + reviewSlides.length) % reviewSlides.length;
        reviewSlides.forEach((s, i) => s.classList.toggle('is-active', i === reviewIdx));
    }
    document.getElementById('kckReviewPrev')?.addEventListener('click', () => showReview(reviewIdx - 1));
    document.getElementById('kckReviewNext')?.addEventListener('click', () => showReview(reviewIdx + 1));

    // 7. FAQ Accordion
    document.querySelectorAll('[data-faq-item]').forEach(item => {
        const btn = item.querySelector('.kck-faq-q');
        const panel = item.querySelector('.kck-faq-a');
        if (!btn || !panel) return;
        btn.addEventListener('click', () => {
            const isOpen = item.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', String(isOpen));
            panel.hidden = !isOpen;
        });
    });

    // 8. Live Inquiry Submission to Backend Admin Dashboard (`POST /api/v1/public/inquiries`)
    async function submitInquiryForm(form, feedbackEl) {
        const submitBtn = form.querySelector('[type="submit"]');
        const fd = new FormData(form);
        const payload = Object.fromEntries(fd.entries());
        payload.source_page = window.location.pathname;

        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await fetch('/api/v1/public/inquiries', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Could not submit inquiry.');
            if (feedbackEl) {
                feedbackEl.textContent = data.message || 'Thank you! Your request has been sent to the KCK dispatch desk.';
                feedbackEl.hidden = false;
            }
            form.reset();
        } catch (err) {
            if (feedbackEl) {
                feedbackEl.textContent = err.message || 'Please call our 24/7 hotline directly.';
                feedbackEl.hidden = false;
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    const estimateForm = document.getElementById('kckEstimateForm');
    if (estimateForm) {
        estimateForm.addEventListener('submit', e => {
            e.preventDefault();
            submitInquiryForm(estimateForm, document.getElementById('kckEstimateFeedback'));
        });
    }

    document.querySelectorAll('[data-kck-inquiry-form]').forEach(form => {
        form.addEventListener('submit', e => {
            e.preventDefault();
            const feedback = form.parentElement?.querySelector('.kck-form-feedback') || form.nextElementSibling;
            submitInquiryForm(form, feedback);
        });
    });

    const newsForm = document.getElementById('kckNewsletterForm');
    if (newsForm) {
        newsForm.addEventListener('submit', e => {
            e.preventDefault();
            submitInquiryForm(newsForm, document.getElementById('kckNewsletterMsg'));
        });
    }

    // 9. Scroll-to-Top Button
    const scrollBtn = document.getElementById('kckScrollTop');
    if (scrollBtn) {
        window.addEventListener('scroll', () => {
            scrollBtn.classList.toggle('is-visible', window.scrollY > 450);
        }, { passive: true });
        scrollBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 10. Graceful Image Fallback
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', () => {
            if (!img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = '1';
                img.src = '/site/images/service-ac.svg';
            }
        });
    });
})();
