@php
    $estimate = $site['estimate'] ?? [];
@endphp

<section id="estimate" class="kck-estimate">
    <div class="kck-container">
        <div class="kck-estimate__grid">
            <div>
                <div class="kck-exp__watermark" aria-hidden="true">{{ $estimate['years'] ?? '15+' }}</div>
                <h2 class="kck-section-title">{{ $estimate['experience_title'] ?? 'Years Working Experience in HVAC & Refrigeration' }}</h2>
                @if(!empty($estimate['experience_text']))
                    <p style="margin-top: 16px; max-width: 58ch;">{{ $estimate['experience_text'] }}</p>
                @endif
                @if(!empty($estimate['highlights']))
                    <ul class="kck-exp__list">
                        @foreach($estimate['highlights'] as $point)
                            <li>
                                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="kck-form-card">
                <h3>{{ $estimate['form_title'] ?? 'Free Estimate' }}</h3>
                <p>{{ $estimate['form_subtitle'] ?? 'Tell us your cooling issue or installation requirement and our dispatch desk will call back promptly.' }}</p>

                <form id="kckEstimateForm" class="kck-form-grid">
                    <input class="kck-input" type="text" name="name" placeholder="Your Name" aria-label="Your Name" autocomplete="name" required>
                    <input class="kck-input" type="tel" name="phone" placeholder="Phone Number" aria-label="Phone Number" autocomplete="tel" required>
                    <div class="kck-full">
                        <select class="kck-input" name="service" aria-label="Select Service Type">
                            @foreach($estimate['service_options'] ?? ['AC Repair & Diagnostics', 'Inverter AC Installation', 'Commercial Cold Room / Chiller', 'Preventative Maintenance (AMC)'] as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="kck-full">
                        <textarea class="kck-input" name="message" placeholder="Location & brief description of the issue…" aria-label="Location and description" required></textarea>
                    </div>
                    <div class="kck-full">
                        <button type="submit" class="kck-form-submit">Send Service Request</button>
                    </div>
                </form>
                <div id="kckEstimateFeedback" class="kck-form-feedback" role="status" hidden></div>
            </div>
        </div>
    </div>
</section>
