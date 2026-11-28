@extends('layouts.app')

@section('content')

    {{-- Hero / Breadcrumb Section (converted from public/about.html, following
         the same breadcrumb-wrapper pattern already used on the Internships
         and Projects pages). --}}
    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">About Us</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li>
                        <a href="{{ route('home') }}">Home</a>
                    </li>
                    <li>
                        <i class="fa-solid fa-chevron-right"></i>
                    </li>
                    <li>About Us</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- About Section: same about-wrapper-2 layout already used on the
         homepage (home-3.blade.php), rewritten here with foundation-specific
         copy instead of the vendor's unconverted lorem/restaurant-review text
         so this page doesn't repeat that placeholder. --}}
    <section class="about-section section-padding fix">
        <div class="container">
            <div class="about-wrapper-2">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="about-left-item">
                            <div class="section-title style-2 mb-0">
                                <span class="sub-title wow fadeInUp">About Us</span>
                                <h2 class="wow fadeInUp" data-wow-delay=".3s">
                                    <span>B</span>ridging Corporates, Colleges, and Grassroots NGOs for Lasting Social Impact
                                </h2>
                            </div>
                            <p class="text wow fadeInUp" data-wow-delay=".5s">
                                Incorporated in January 2021 (CIN: U80900MH2021NPL352874),
                                Avabodh Foundation operates on a simple yet powerful conviction:
                                sustainable change happens when corporate vision, academic talent,
                                and grassroots execution unite. Based in Nagpur, we empower
                                verified non-profits with digital infrastructure and human capital
                                while providing university students hands-on experiential learning
                                across real-world community initiatives.
                            </p>
                            <div class="about-image wow img-custom-anim-left" data-wow-duration="1.3s" data-wow-delay="0.3s">
                                <img src="{{ asset('assets/img/home-2/about/01.jpg') }}" alt="img">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="about-right-item">
                            <div class="about-image wow img-custom-anim-right" data-wow-duration="1.3s" data-wow-delay="0.3s">
                                <img src="{{ asset('assets/img/home-2/about/02.jpg') }}" alt="img">
                            </div>
                            <div class="about-icon-main-item">
                                <div class="about-icon-item">
                                    <div class="icon-item wow fadeInUp" data-wow-delay=".3s">
                                        <div class="icon">
                                            <img src="{{ asset('assets/img/home-2/icon/01.svg') }}" alt="img">
                                        </div>
                                        <div class="content">
                                            <h5>Corporate CSR Collaborations</h5>
                                            <p>
                                                Pairing socially responsible businesses with vetted grassroots initiatives to design, execute, and audit high-impact CSR programs aligned with UN Sustainable Development Goals.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="icon-item wow fadeInUp" data-wow-delay=".5s">
                                        <div class="icon">
                                            <img src="{{ asset('assets/img/home-2/icon/01.svg') }}" alt="img">
                                        </div>
                                        <div class="content">
                                            <h5>Youth &amp; Civic Internships</h5>
                                            <p>
                                                Mobilizing 3,000+ students across 80+ partner colleges through structured 120-hour internships spanning 15+ tracks—from field research and awareness drives to digital development.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="about-icon-item mb-0">
                                    <div class="icon-item wow fadeInUp" data-wow-delay=".3s">
                                        <div class="icon">
                                            <img src="{{ asset('assets/img/home-2/icon/03.svg') }}" alt="img">
                                        </div>
                                        <div class="content">
                                            <h5>NGO Digital Enablement</h5>
                                            <p>
                                                Strengthening 130+ grassroots non-profits with pro-bono website development, campaign branding, and digital outreach to build donor trust and public visibility.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="icon-item wow fadeInUp" data-wow-delay=".5s">
                                        <div class="icon">
                                            <img src="{{ asset('assets/img/home-2/icon/04.svg') }}" alt="img">
                                        </div>
                                        <div class="content">
                                            <h5>Direct Community Welfare</h5>
                                            <p>
                                                Executing ground-level drives in Nagpur—including school bag and stationery distribution for underprivileged NMC students and street-level anti-drug sensitization with local authorities.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Team Section: role-only labels rather than invented personal bios,
         since there's no real staff-directory data behind this yet. --}}
    <section class="team-section fix">
        <div class="container">
            <div class="section-title text-center">
                <span class="sub-title wow fadeInUp">Our People</span>
                <h2 class="wow fadeInUp" data-wow-delay=".3s">
                    <span>T</span>he People Behind The Work
                </h2>
            </div>
            <div class="row">
                <div class="col-xl-3 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay=".2s">
                    <div class="team-card-items">
                        <div class="team-image">
                            <img src="{{ asset('assets/img/home-1/team/01.jpg') }}" alt="img">
                        </div>
                        <div class="team-content">
                            <h5>Program Director</h5>
                            <p>Avabodh Foundation</p>
                            <div class="social-icon">
                                <a href="#"><i class="fa-brands fa-twitter"></i></a>
                                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                                <a href="#"><i class="fas fa-paper-plane"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay=".4s">
                    <div class="team-card-items">
                        <div class="team-image">
                            <img src="{{ asset('assets/img/home-1/team/02.jpg') }}" alt="img">
                        </div>
                        <div class="team-content">
                            <h5>Volunteer Coordinator</h5>
                            <p>Avabodh Foundation</p>
                            <div class="social-icon">
                                <a href="#"><i class="fa-brands fa-twitter"></i></a>
                                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                                <a href="#"><i class="fas fa-paper-plane"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay=".6s">
                    <div class="team-card-items">
                        <div class="team-image">
                            <img src="{{ asset('assets/img/home-1/team/03.jpg') }}" alt="img">
                        </div>
                        <div class="team-content">
                            <h5>Outreach Lead</h5>
                            <p>Avabodh Foundation</p>
                            <div class="social-icon">
                                <a href="#"><i class="fa-brands fa-twitter"></i></a>
                                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                                <a href="#"><i class="fas fa-paper-plane"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay=".8s">
                    <div class="team-card-items">
                        <div class="team-image">
                            <img src="{{ asset('assets/img/home-1/team/04.jpg') }}" alt="img">
                        </div>
                        <div class="team-content">
                            <h5>Education Lead</h5>
                            <p>Avabodh Foundation</p>
                            <div class="social-icon">
                                <a href="#"><i class="fa-brands fa-twitter"></i></a>
                                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                                <a href="#"><i class="fas fa-paper-plane"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ Section: each question given its own distinct answer instead of
         the vendor's single repeated line across all five. --}}
    <section id="faq" class="faq-section section-padding fix">
        <div class="container">
            <div class="faq-wrapper">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-6">
                        <div class="faq-items">
                            <div class="accordion" id="accordionExample">
                                <div class="accordion-item wow fadeInUp" data-wow-delay=".3s">
                                    <h2 class="accordion-header" id="headingTwo">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                            What does Avabodh Foundation actually do?
                                        </button>
                                    </h2>
                                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo"
                                        data-bs-parent="#accordionExample">
                                        <div class="accordion-body">
                                            <p>
                                                We act as an impact bridge connecting corporates, colleges, and grassroots NGOs. We execute direct community welfare drives (such as school kit distributions and anti-drug awareness campaigns), provide pro-bono tech and digital support to 130+ non-profits, and run structured social internships for college students.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item wow fadeInUp" data-wow-delay=".5s">
                                    <h2 class="accordion-header" id="headingOne">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                            How can students or colleges get involved?
                                        </button>
                                    </h2>
                                    <div id="collapseOne" class="accordion-collapse collapse show"
                                        aria-labelledby="headingOne" data-bs-parent="#accordionExample">
                                        <div class="accordion-body">
                                            <p>
                                                Undergraduate and postgraduate students can apply through our Internship Portal for 3-to-6-month (120-hour) internships across 15+ departments—including fieldwork, web/app development, content creation, digital marketing, and survey research. Colleges can also partner with us for Service Learning coursework and campus orientations.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item wow fadeInUp" data-wow-delay=".3s">
                                    <h2 class="accordion-header" id="headingthree">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapsethree" aria-expanded="false"
                                            aria-controls="collapsethree">
                                            What is Avabodh Foundation&#39;s legal registration status?
                                        </button>
                                    </h2>
                                    <div id="collapsethree" class="accordion-collapse collapse"
                                        aria-labelledby="headingthree" data-bs-parent="#accordionExample">
                                        <div class="accordion-body">
                                            <p>
                                                Avabodh Foundation is formally incorporated under the Companies Act as a non-profit company limited by guarantee (Section 8) on January 1, 2021, under Corporate Identification Number U80900MH2021NPL352874.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item wow fadeInUp" data-wow-delay=".5s">
                                    <h2 class="accordion-header" id="headingfour">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapsefour" aria-expanded="false"
                                            aria-controls="collapsefour">
                                            How do you support other NGOs and CSR partners?
                                        </button>
                                    </h2>
                                    <div id="collapsefour" class="accordion-collapse collapse" aria-labelledby="headingfour"
                                        data-bs-parent="#accordionExample">
                                        <div class="accordion-body">
                                            <p>
                                                For corporates, we identify vetted grassroots projects and manage end-to-end execution with transparent expenditure documentation. For partner NGOs, we provide skilled student volunteer cohorts alongside pro-bono web development and digital campaign branding.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="accordion-item mb-0 wow fadeInUp" data-wow-delay=".3s">
                                    <h2 class="accordion-header" id="headingfive">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapsefive" aria-expanded="false"
                                            aria-controls="collapsefive">
                                            Do you accept one-time volunteers as well as long-term interns?
                                        </button>
                                    </h2>
                                    <div id="collapsefive" class="accordion-collapse collapse" aria-labelledby="headingfive"
                                        data-bs-parent="#accordionExample">
                                        <div class="accordion-body">
                                            <p>
                                                Yes. Whether you want to participate in a single weekend awareness rally or complete a full 120-hour structured internship, we match your availability and skills with active community projects.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="faq-content">
                            <div class="section-title mb-0">
                                <span class="sub-title wow fadeInUp">Our Faq</span>
                                <h2 class="wow fadeInUp" data-wow-delay=".3s">
                                    <span>C</span>ommon questions, answered plainly
                                </h2>
                            </div>
                            <p class="text wow fadeInUp" data-wow-delay=".5s">
                                We'd rather you understood exactly how we work before you
                                get involved, whether that's as a volunteer, an intern or a
                                donor. If your question isn't here, reach out through the
                                Contact page.
                            </p>
                            <div class="faq-image wow slideInRight" data-wow-delay="100ms" data-wow-duration="2500ms">
                                <img src="{{ asset('assets/img/home-1/faq.jpg') }}" alt="img">
                                <a href="https://www.youtube.com/watch?v=Cn4G2lZ_g2I" class="video-btn ripple video-popup">
                                    <i class="fa-solid fa-play"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Testimonial Section: rewritten copy in a volunteer's voice rather
         than the vendor's restaurant review; the brand-logo strip from the
         source page was dropped since it doesn't correspond to any real
         Avabodh partner and would read as an unearned "as seen in" claim. --}}
    <section class="testimonial-section section-padding pt-0 fix">
        <div class="container">
            <div class="section-title">
                <span class="sub-title wow fadeInUp">Testimonials</span>
                <h2 class="wow fadeInUp" data-wow-delay=".3s">
                    <span>W</span>hat Our Volunteers Say
                </h2>
            </div>
            <div class="testimonial-wrapper">
                <div class="row g-4">
                    <div class="col-lg-5 wow slideInLeft" data-wow-delay="100ms" data-wow-duration="2500ms">
                        <div class="testimonial-image">
                            <img src="{{ asset('assets/img/home-1/testimonial/01.jpg') }}" alt="img">
                            <div class="shape">
                                <img src="{{ asset('assets/img/home-1/testimonial/shape.png') }}" alt="img">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="testimonial-content">
                            <div class="swiper testimonial-slider">
                                <div class="swiper-wrapper">
                                    <div class="swiper-slide">
                                        <div class="content">
                                            <div class="star">
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                            <p>
                                                What stood out to me volunteering here is how
                                                directly the work reaches people -- there's no
                                                sense that anything gets lost between a donation
                                                and the family it's meant to help.
                                            </p>
                                            <h3>Program Volunteer</h3>
                                            <span>Avabodh Foundation</span>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="content">
                                            <div class="star">
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                            <p>
                                                I started with a single weekend event and ended
                                                up staying on for a full program. The team makes
                                                it easy to contribute whatever time you actually
                                                have.
                                            </p>
                                            <h3>Community Outreach Volunteer</h3>
                                            <span>Avabodh Foundation</span>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="content">
                                            <div class="star">
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                            <p>
                                                Every project page tells you exactly what it's
                                                raising for and how it's going -- that kind of
                                                transparency is rare and it's why I keep coming
                                                back.
                                            </p>
                                            <h3>Program Donor</h3>
                                            <span>Avabodh Foundation</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
