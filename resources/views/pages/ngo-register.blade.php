@php($headerVariant = 'inner')
@extends('layouts.app')

@section('content')

    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">Register Your NGO</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="{{ route('ngo') }}">NGO Network</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>Register</li>
                </ul>
            </div>
        </div>
    </div>

    <section class="ngo-form-page section-padding">
        <div class="container">

            @if (session('ngoRegistered'))
                <div class="ngo-success text-center">
                    <div class="ngo-success-badge"><i class="fa-solid fa-check"></i></div>
                    <h2>Thank you for registering!</h2>
                    <p>
                        We have received the details of <strong>{{ session('ngoRegistered') }}</strong>.
                        Our team will review your registration, and once it is approved your NGO will
                        appear on the Avabodh NGO Network with its own profile page. We will contact you
                        on the email address you provided if we need anything else.
                    </p>
                    <ul class="ngo-success-steps">
                        <li><span>1</span> Registration received</li>
                        <li><span>2</span> Review by our team</li>
                        <li><span>3</span> Your NGO goes live</li>
                    </ul>
                    <a href="{{ route('ngo') }}" class="theme-btn">Back To NGO Network <i class="fa-solid fa-arrow-right-long"></i></a>
                </div>
            @else
                <div class="section-title text-center mx-auto" style="max-width: 760px;">
                    <span class="sub-title wow fadeInUp">Join The Network</span>
                    <h2 class="wow fadeInUp" data-wow-delay=".3s"><span>N</span>GO Information Collection Form</h2>
                    <p class="mt-3">
                        Tell us about your organisation. Once our team approves your registration, your NGO is
                        listed on the Avabodh NGO Network with its own profile page.
                    </p>
                </div>

                <div class="ngo-perks">
                    <div class="ngo-perk"><i class="fa-solid fa-id-card"></i><div><strong>Your own profile page</strong><span>Mission, projects, photos and contacts in one place</span></div></div>
                    <div class="ngo-perk"><i class="fa-solid fa-people-group"></i><div><strong>Join a trusted network</strong><span>Connect with institutions, NGOs and CSR partners</span></div></div>
                    <div class="ngo-perk"><i class="fa-solid fa-hand-holding-heart"></i><div><strong>Reach more donors</strong><span>Optionally show your donation details publicly</span></div></div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger" id="ngo-form-errors">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-4 mt-1">
                    <div class="col-lg-3">
                        <aside class="ngo-steps" id="ngo-steps">
                            <div class="ngo-progress">
                                <div class="ngo-progress-top"><span>Form progress</span><strong id="ngo-progress-text">0%</strong></div>
                                <div class="ngo-progress-bar"><div id="ngo-progress-fill"></div></div>
                            </div>
                            <nav>
                                <a href="#sec-1" class="ngo-step" data-section="sec-1"><span class="ngo-step-icon"><i class="fa-solid fa-landmark"></i></span><span>Basic &amp; Legal Identity</span></a>
                                <a href="#sec-2" class="ngo-step" data-section="sec-2"><span class="ngo-step-icon"><i class="fa-solid fa-address-book"></i></span><span>Contact &amp; Key Personnel</span></a>
                                <a href="#sec-3" class="ngo-step" data-section="sec-3"><span class="ngo-step-icon"><i class="fa-solid fa-circle-info"></i></span><span>About the Organisation</span></a>
                                <a href="#sec-4" class="ngo-step" data-section="sec-4"><span class="ngo-step-icon"><i class="fa-solid fa-images"></i></span><span>Media &amp; Visual Assets</span></a>
                                <a href="#sec-5" class="ngo-step" data-section="sec-5"><span class="ngo-step-icon"><i class="fa-solid fa-hand-holding-dollar"></i></span><span>Donation &amp; Bank Details</span></a>
                            </nav>
                            <p class="ngo-steps-note"><i class="fa-solid fa-lock"></i> Fields marked <span class="text-danger">*</span> are required.</p>
                        </aside>
                    </div>

                    <div class="col-lg-9">
                        <form action="{{ route('ngo.register.store') }}" method="POST" enctype="multipart/form-data" novalidate id="ngo-register-form">
                            @csrf

                            {{-- Honeypot: hidden from people, often filled in by bots. --}}
                            <div style="position:absolute;left:-9999px;" aria-hidden="true">
                                <label for="company_website">Leave this field empty</label>
                                <input type="text" name="company_website" id="company_website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="ngo-card" id="sec-1" data-required-section="1">
                                <div class="ngo-card-head">
                                    <span class="ngo-card-num">1</span>
                                    <div><h3>Basic &amp; Legal Identity</h3><p>Who you are and how you are registered.</p></div>
                                </div>
                                <div class="row g-4">
                                    <x-ngo-field name="legal_name" label="NGO full legal name" required icon="fa-regular fa-building" />
                                    <x-ngo-field name="display_name" label="Display / operating name (if different)" icon="fa-solid fa-signature" />
                                    <x-ngo-field name="established_year" label="Year of establishment" type="number" required placeholder="e.g. 2015" inputmode="numeric" icon="fa-regular fa-calendar" />
                                    <x-ngo-field name="registration_details" label="Registration number & type" required placeholder="e.g. Trust - E-1234, Section 8 Company" icon="fa-solid fa-file-contract" />
                                    <x-ngo-field name="tax_certifications" label="Tax exemption / certification status" placeholder="e.g. 80G, 12A, FCRA, CSR-1" icon="fa-solid fa-certificate" />
                                    <x-ngo-field name="focus_sectors" label="Primary focus sectors / domains" required placeholder="Separate with commas" hint="e.g. Education, Healthcare, Environment, Rural Development" icon="fa-solid fa-bullseye" />
                                    <x-ngo-field name="tag_line" label="Tagline / catchphrase" required col="col-12" icon="fa-solid fa-quote-left" />
                                </div>
                            </div>

                            <div class="ngo-card" id="sec-2" data-required-section="1">
                                <div class="ngo-card-head">
                                    <span class="ngo-card-num">2</span>
                                    <div><h3>Contact &amp; Key Personnel</h3><p>How visitors and our team can reach you.</p></div>
                                </div>
                                <div class="row g-4">
                                    <x-ngo-field name="founder_name" label="Founder / president / director (name & designation)" required icon="fa-solid fa-user-tie" />
                                    <x-ngo-field name="contact_person" label="Primary contact person (name & title)" required icon="fa-regular fa-id-badge" />
                                    <x-ngo-field name="contact_phone" label="Official contact number / WhatsApp" type="tel" required inputmode="tel" icon="fa-solid fa-phone-volume" />
                                    <x-ngo-field name="contact_email" label="Official email address" type="email" required icon="fa-regular fa-envelope" />
                                    <x-ngo-field name="website_url" label="Official website URL" type="url" placeholder="https://" col="col-12" icon="fa-solid fa-globe" />
                                    <x-ngo-field name="social_links.facebook" label="Facebook" type="url" placeholder="https://facebook.com/..." icon="fa-brands fa-facebook-f" />
                                    <x-ngo-field name="social_links.instagram" label="Instagram" type="url" placeholder="https://instagram.com/..." icon="fa-brands fa-instagram" />
                                    <x-ngo-field name="social_links.linkedin" label="LinkedIn" type="url" placeholder="https://linkedin.com/..." icon="fa-brands fa-linkedin-in" />
                                    <x-ngo-field name="social_links.youtube" label="YouTube" type="url" placeholder="https://youtube.com/..." icon="fa-brands fa-youtube" />
                                    <x-ngo-field name="social_links.x" label="X (Twitter)" type="url" placeholder="https://x.com/..." icon="fa-brands fa-x-twitter" />
                                    <x-ngo-field name="location" label="City & state" required placeholder="e.g. Nagpur, Maharashtra" icon="fa-solid fa-location-dot" />
                                    <x-ngo-field name="address" label="Registered address" type="textarea" rows="2" required />
                                    <x-ngo-field name="operating_address" label="Operating / branch office address" type="textarea" rows="2" />
                                </div>
                            </div>

                            <div class="ngo-card" id="sec-3" data-required-section="1">
                                <div class="ngo-card-head">
                                    <span class="ngo-card-num">3</span>
                                    <div><h3>About the Organisation</h3><p>This is the content shown on your public profile page.</p></div>
                                </div>
                                <div class="row g-4">
                                    <x-ngo-field name="description" label="Short summary (1-2 sentences for the listing card)" type="textarea" rows="2" required maxlength="500" col="col-12" />
                                    <x-ngo-field name="mission" label="Mission statement" type="textarea" rows="3" required />
                                    <x-ngo-field name="vision" label="Vision statement" type="textarea" rows="3" />
                                    <x-ngo-field name="details" label="About us / detailed overview" type="textarea" rows="6" required col="col-12" hint="Leave a blank line between paragraphs." />
                                    <x-ngo-field name="ongoing_projects" label="Key ongoing projects & initiatives" type="textarea" rows="5" col="col-12" />
                                    <x-ngo-field name="achievements" label="Key achievements & impact metrics" type="textarea" rows="4" col="col-12" hint="e.g. beneficiaries reached, projects completed." />
                                </div>
                            </div>

                            <div class="ngo-card" id="sec-4">
                                <div class="ngo-card-head">
                                    <span class="ngo-card-num">4</span>
                                    <div><h3>Media &amp; Visual Assets</h3><p>Photos make your profile stand out. <span class="ngo-chip">Optional</span></p></div>
                                </div>
                                <div class="row g-4">
                                    <x-ngo-field name="logo" label="NGO logo" type="file" hint="JPG, PNG or WebP - up to 2 MB" />
                                    <x-ngo-field name="cover_image" label="Header / cover banner image" type="file" hint="Wide image - up to 4 MB" />

                                    <div class="col-12">
                                        <span class="ngo-label">Project / activity photos (up to 5, with brief captions)</span>
                                        <div class="ngo-photos">
                                            @foreach (range(0, 4) as $i)
                                                <div class="ngo-photo-row {{ $i > 1 && ! old('gallery_captions.'.$i) && ! $errors->has('gallery.'.$i) ? 'd-none' : '' }}">
                                                    <div class="row g-3 align-items-start">
                                                        <x-ngo-field :name="'gallery.'.$i" type="file" bare col="col-md-5" hint="Up to 4 MB" />
                                                        <div class="col-md-7">
                                                            <div class="ngo-input">
                                                                <input type="text" name="gallery_captions[{{ $i }}]" placeholder="Caption for photo {{ $i + 1 }} (optional)"
                                                                       value="{{ old('gallery_captions.'.$i) }}" maxlength="255">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" class="ngo-add-photo" id="ngo-add-photo"><i class="fa-solid fa-circle-plus"></i> Add another photo</button>
                                    </div>

                                    <x-ngo-field name="video_url" label="Documentary / promotional video URL" type="url" placeholder="YouTube, Vimeo or Drive link" icon="fa-brands fa-youtube" />
                                    <x-ngo-field name="brochure_url" label="Brochure or annual report PDF link" type="url" placeholder="https://" icon="fa-solid fa-file-pdf" />
                                </div>
                            </div>

                            <div class="ngo-card" id="sec-5">
                                <div class="ngo-card-head">
                                    <span class="ngo-card-num">5</span>
                                    <div><h3>Donation &amp; Bank Details</h3><p>Shown publicly on your profile so visitors can donate. <span class="ngo-chip">Optional</span></p></div>
                                </div>
                                <div class="ngo-notice"><i class="fa-solid fa-circle-info"></i> Leave this whole section empty if you do not want a donation box on your profile.</div>
                                <div class="row g-4">
                                    <x-ngo-field name="bank_account_holder" label="Account holder name (legal registered name)" icon="fa-solid fa-user" />
                                    <x-ngo-field name="bank_name" label="Bank name" icon="fa-solid fa-building-columns" />
                                    <x-ngo-field name="bank_branch" label="Branch name & address" icon="fa-solid fa-code-branch" />
                                    <x-ngo-field name="bank_account_number" label="Account number" inputmode="numeric" maxlength="20" icon="fa-solid fa-hashtag" />
                                    <x-ngo-field name="bank_ifsc" label="IFSC code / SWIFT code" maxlength="11" icon="fa-solid fa-barcode" />
                                    <x-ngo-field name="upi_id" label="UPI ID" placeholder="name@bank" icon="fa-solid fa-at" />
                                    <x-ngo-field name="upi_qr_image" label="UPI QR code image" type="file" hint="JPG, PNG or WebP - up to 2 MB" />
                                    <x-ngo-field name="donor_tax_benefit" label="Tax exemption benefit details for donors" type="textarea" rows="3" placeholder="e.g. 80G tax receipt available" />
                                </div>
                            </div>

                            <div class="ngo-card ngo-submit-card" id="sec-6">
                                <label class="ngo-consent" for="consent">
                                    <input type="checkbox" name="consent" id="consent" value="1" @checked(old('consent')) class="@error('consent') is-invalid @enderror">
                                    <span>
                                        I confirm that the information above is correct and that Avabodh Foundation may
                                        publish it on the NGO Network page once approved. <span class="text-danger">*</span>
                                    </span>
                                </label>
                                @error('consent')
                                    <div class="text-danger small mb-3">{{ $message }}</div>
                                @enderror
                                <div class="ngo-submit-row">
                                    <p><i class="fa-solid fa-shield-halved"></i> Your registration is reviewed before anything is published.</p>
                                    <button type="submit" class="theme-btn">Submit For Approval <i class="fa-solid fa-arrow-right-long"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @push('styles')
        <style>
            /* ---------- NGO registration form ---------- */
            .ngo-form-page { background-color: var(--bg); }
            /* The theme capitalises every word site-wide, which turns "NGO" into "Ngo"
               and breaks sentences; keep this form's text as written. */
            .ngo-form-page,
            .ngo-form-page input,
            .ngo-form-page textarea,
            .ngo-form-page .ngo-label,
            .ngo-form-page h2,
            .ngo-form-page h3 { text-transform: none; }

            .ngo-perks {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 20px;
                margin: 40px 0 32px;
            }
            .ngo-perk {
                display: flex;
                gap: 16px;
                align-items: center;
                background-color: var(--white);
                border: 1px solid var(--border);
                border-radius: 16px;
                padding: 20px 22px;
                box-shadow: var(--box-shadow);
            }
            .ngo-perk > i {
                flex: 0 0 52px;
                width: 52px;
                height: 52px;
                border-radius: 14px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                color: #fff;
                background-color: var(--theme-2);
            }
            .ngo-perk strong { display: block; color: var(--heading); margin-bottom: 2px; }
            .ngo-perk span { font-size: 13px; color: var(--text-2); line-height: 1.5; display: block; }

            /* Sidebar: progress + section steps */
            .ngo-steps {
                position: sticky;
                top: 110px;
                background-color: var(--white);
                border: 1px solid var(--border);
                border-radius: 18px;
                padding: 22px;
                box-shadow: var(--box-shadow);
            }
            .ngo-progress { margin-bottom: 18px; }
            .ngo-progress-top { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px; color: var(--text-2); }
            .ngo-progress-top strong { color: var(--theme); }
            .ngo-progress-bar { height: 8px; border-radius: 99px; background-color: var(--bg); overflow: hidden; }
            #ngo-progress-fill {
                height: 100%;
                width: 0;
                border-radius: 99px;
                background: linear-gradient(90deg, var(--theme), var(--theme-2));
                transition: width 0.4s ease;
            }
            .ngo-step {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 10px 12px;
                border-radius: 12px;
                color: var(--text);
                font-size: 14px;
                font-weight: 600;
                transition: all 0.25s ease;
            }
            .ngo-step:hover, .ngo-step.is-active { background-color: rgba(32, 149, 70, 0.1); color: var(--heading); }
            .ngo-step-icon {
                flex: 0 0 34px;
                width: 34px;
                height: 34px;
                border-radius: 10px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                background-color: var(--bg);
                color: var(--theme-2);
                transition: all 0.25s ease;
            }
            .ngo-step.is-active .ngo-step-icon { background-color: var(--theme-2); color: #fff; }
            .ngo-step.is-done .ngo-step-icon { background-color: var(--theme); color: #fff; }
            .ngo-step.is-done .ngo-step-icon i::before { content: "\f00c"; }
            .ngo-steps-note { margin: 16px 0 0; font-size: 12px; color: var(--text-2); }

            /* Section cards */
            .ngo-card {
                background-color: var(--white);
                border: 1px solid var(--border);
                border-radius: 20px;
                padding: 32px;
                margin-bottom: 24px;
                box-shadow: var(--box-shadow);
                scroll-margin-top: 110px;
            }
            .ngo-card-head {
                display: flex;
                align-items: center;
                gap: 16px;
                margin-bottom: 26px;
                padding-bottom: 20px;
                border-bottom: 1px dashed var(--border);
            }
            .ngo-card-head h3 { margin: 0 0 2px; font-size: 22px; }
            .ngo-card-head p { margin: 0; font-size: 14px; color: var(--text-2); }
            .ngo-card-num {
                flex: 0 0 46px;
                width: 46px;
                height: 46px;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-weight: 700;
                font-size: 18px;
                color: #fff;
                background: linear-gradient(135deg, var(--theme), var(--theme-2));
            }
            .ngo-chip {
                display: inline-block;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                padding: 2px 10px;
                border-radius: 99px;
                background-color: rgba(198, 134, 66, 0.15);
                color: var(--earth-brown);
                margin-left: 6px;
            }
            .ngo-notice {
                display: flex;
                gap: 10px;
                align-items: center;
                padding: 12px 16px;
                margin-bottom: 22px;
                border-radius: 12px;
                font-size: 14px;
                background-color: rgba(0, 174, 241, 0.1);
                color: var(--heading);
            }
            .ngo-notice i { color: var(--secondary); }

            /* Fields */
            .ngo-label { display: block; font-weight: 600; color: var(--heading); margin-bottom: 8px; font-size: 14px; }
            .ngo-hint { font-size: 12px; color: var(--text-2); margin-top: 6px; }
            .ngo-input { position: relative; }
            .ngo-input input,
            .ngo-input textarea {
                width: 100%;
                border: 1px solid var(--border);
                border-radius: 12px;
                background-color: var(--white);
                padding: 14px 16px;
                color: var(--heading);
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }
            .ngo-input.has-icon input { padding-left: 46px; }
            .ngo-input-icon {
                position: absolute;
                left: 16px;
                top: 17px;
                font-size: 15px;
                color: var(--text-2);
                pointer-events: none;
                transition: color 0.2s ease;
            }
            .ngo-input input:focus,
            .ngo-input textarea:focus {
                outline: none;
                border-color: var(--theme);
                box-shadow: 0 0 0 4px rgba(32, 149, 70, 0.12);
            }
            .ngo-input:focus-within .ngo-input-icon { color: var(--theme); }
            .ngo-input input.is-invalid,
            .ngo-input textarea.is-invalid { border-color: #dc3545 !important; box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1); }
            .ngo-input textarea { resize: vertical; min-height: 56px; }
            .ngo-counter { position: absolute; right: 12px; bottom: 8px; font-size: 11px; color: var(--text-2); background: var(--white); padding: 0 4px; }

            /* Upload drop areas */
            .ngo-drop {
                position: relative;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 2px;
                min-height: 130px;
                padding: 18px 14px;
                text-align: center;
                cursor: pointer;
                border: 2px dashed var(--border);
                border-radius: 14px;
                background-color: var(--bg);
                overflow: hidden;
                transition: all 0.25s ease;
            }
            .ngo-drop:hover { border-color: var(--theme); background-color: rgba(32, 149, 70, 0.05); }
            .ngo-drop.is-invalid { border-color: #dc3545; }
            .ngo-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
            .ngo-drop-icon { font-size: 26px; color: var(--theme); }
            .ngo-drop-title { font-weight: 700; color: var(--heading); font-size: 14px; }
            .ngo-drop-sub { font-size: 12px; color: var(--text-2); }
            .ngo-drop-file { font-size: 12px; font-weight: 600; color: var(--theme); word-break: break-all; max-width: 100%; }
            .ngo-drop-preview { max-height: 90px; max-width: 100%; border-radius: 10px; margin-bottom: 6px; object-fit: contain; }
            .ngo-drop.has-file { border-style: solid; border-color: var(--theme); background-color: rgba(32, 149, 70, 0.06); }
            .ngo-drop.has-file .ngo-drop-icon, .ngo-drop.has-file .ngo-drop-title { display: none; }
            .ngo-photo-row { margin-bottom: 14px; }
            .ngo-photo-row .ngo-drop { min-height: 96px; }
            .ngo-add-photo { background: none; border: none; padding: 4px 0; font-weight: 700; color: var(--theme); cursor: pointer; }
            .ngo-add-photo i { margin-right: 6px; }

            /* Submit */
            .ngo-submit-card { background: linear-gradient(135deg, rgba(32, 149, 70, 0.08), rgba(0, 174, 241, 0.06)); }
            .ngo-consent { display: flex; gap: 12px; align-items: flex-start; cursor: pointer; margin-bottom: 20px; color: var(--heading); }
            .ngo-consent input { width: 20px; height: 20px; margin-top: 3px; flex: 0 0 20px; accent-color: var(--theme); }
            .ngo-submit-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
            .ngo-submit-row p { margin: 0; font-size: 13px; color: var(--text-2); }
            .ngo-submit-row p i { color: var(--theme); margin-right: 6px; }

            /* Thank-you state */
            .ngo-success {
                max-width: 740px;
                margin: 0 auto;
                padding: 56px 32px;
                background-color: var(--white);
                border-radius: 24px;
                border: 1px solid var(--border);
                box-shadow: var(--box-shadow);
            }
            .ngo-success-badge {
                width: 84px; height: 84px; margin: 0 auto 20px; border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                font-size: 36px; color: #fff;
                background: linear-gradient(135deg, var(--theme), var(--theme-2));
                box-shadow: 0 0 0 10px rgba(32, 149, 70, 0.12);
            }
            .ngo-success p { margin: 14px 0 26px; }
            .ngo-success-steps { display: flex; justify-content: center; flex-wrap: wrap; gap: 14px 28px; margin-bottom: 30px; }
            .ngo-success-steps li { display: flex; align-items: center; gap: 10px; font-weight: 600; color: var(--heading); }
            .ngo-success-steps span {
                width: 28px; height: 28px; border-radius: 50%; display: inline-flex;
                align-items: center; justify-content: center; font-size: 13px;
                background-color: rgba(32, 149, 70, 0.14); color: var(--theme);
            }

            @media (max-width: 991px) {
                .ngo-perks { grid-template-columns: 1fr; }
                /* On phones/tablets the progress sits in a slim bar fixed to the bottom of
                   the screen while the form is on screen (script below toggles .is-hidden). */
                .ngo-steps {
                    position: fixed;
                    top: auto;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    z-index: 50;
                    border-radius: 16px 16px 0 0;
                    padding: 12px 18px;
                    transition: transform 0.3s ease;
                }
                .ngo-steps.is-hidden { transform: translateY(110%); }
                .ngo-steps nav, .ngo-steps-note { display: none; }
                .ngo-progress { margin: 0; }
                .ngo-form-page { padding-bottom: 100px; }
            }
            @media (max-width: 575px) {
                .ngo-card { padding: 22px 18px; }
                .ngo-card-head h3 { font-size: 19px; }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                var form = document.getElementById('ngo-register-form');
                if (!form) { return; }

                // "Add another photo" reveals the next hidden gallery row (max 5 in total).
                var addBtn = document.getElementById('ngo-add-photo');
                function syncAddButton() {
                    if (addBtn && !document.querySelector('.ngo-photo-row.d-none')) { addBtn.style.display = 'none'; }
                }
                if (addBtn) {
                    addBtn.addEventListener('click', function () {
                        var next = document.querySelector('.ngo-photo-row.d-none');
                        if (next) { next.classList.remove('d-none'); }
                        syncAddButton();
                    });
                    syncAddButton();
                }

                // Upload drop areas: show the chosen file name and an image preview.
                form.querySelectorAll('.ngo-drop').forEach(function (drop) {
                    var input = drop.querySelector('input[type=file]');
                    var preview = drop.querySelector('.ngo-drop-preview');
                    var nameEl = drop.querySelector('.ngo-drop-file');
                    input.addEventListener('change', function () {
                        var file = input.files && input.files[0];
                        if (!file) {
                            drop.classList.remove('has-file');
                            nameEl.textContent = '';
                            preview.hidden = true;
                            return;
                        }
                        drop.classList.add('has-file');
                        nameEl.textContent = file.name;
                        if (file.type.indexOf('image/') === 0) {
                            preview.src = URL.createObjectURL(file);
                            preview.hidden = false;
                        }
                        updateProgress();
                    });
                });

                // Live character counter on fields with a maxlength.
                form.querySelectorAll('.ngo-counter').forEach(function (counter) {
                    var field = document.getElementById(counter.dataset.for);
                    var update = function () { counter.textContent = field.value.length + ' / ' + counter.dataset.max; };
                    field.addEventListener('input', update);
                    update();
                });

                // Progress bar + per-section step status.
                var requiredFields = Array.prototype.slice.call(form.querySelectorAll('[required]'));
                var consent = document.getElementById('consent');
                var steps = document.querySelectorAll('.ngo-step');
                var fill = document.getElementById('ngo-progress-fill');
                var text = document.getElementById('ngo-progress-text');

                function isFilled(el) { return el.value.trim() !== ''; }

                function updateProgress() {
                    var total = requiredFields.length + 1;
                    var done = requiredFields.filter(isFilled).length + (consent.checked ? 1 : 0);
                    var pct = Math.round((done / total) * 100);
                    fill.style.width = pct + '%';
                    text.textContent = pct + '%';

                    steps.forEach(function (step) {
                        var section = document.getElementById(step.dataset.section);
                        var req = Array.prototype.slice.call(section.querySelectorAll('[required]'));
                        var complete;
                        if (req.length) {
                            complete = req.every(isFilled);
                        } else {
                            // Optional sections count as done once anything is filled in.
                            complete = Array.prototype.slice.call(section.querySelectorAll('input:not([type=file]), textarea')).some(isFilled)
                                || Array.prototype.slice.call(section.querySelectorAll('input[type=file]')).some(function (f) { return f.files && f.files.length; });
                        }
                        step.classList.toggle('is-done', complete);
                    });
                }

                form.addEventListener('input', updateProgress);
                form.addEventListener('change', updateProgress);
                updateProgress();

                // Fixed progress bar (small screens): only show it while the form is on screen.
                var stepsBox = document.getElementById('ngo-steps');
                if ('IntersectionObserver' in window && stepsBox) {
                    new IntersectionObserver(function (entries) {
                        stepsBox.classList.toggle('is-hidden', !entries[0].isIntersecting);
                    }, { threshold: 0 }).observe(form);
                }

                // Highlight the section currently in view.
                if ('IntersectionObserver' in window) {
                    var observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) {
                                steps.forEach(function (s) { s.classList.toggle('is-active', s.dataset.section === entry.target.id); });
                            }
                        });
                    }, { rootMargin: '-30% 0px -60% 0px' });
                    document.querySelectorAll('.ngo-card[id^="sec-"]').forEach(function (card) { observer.observe(card); });
                }

                // After a failed submit, scroll the error summary into view.
                var errors = document.getElementById('ngo-form-errors');
                if (errors) { errors.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            })();
        </script>
    @endpush

@endsection
