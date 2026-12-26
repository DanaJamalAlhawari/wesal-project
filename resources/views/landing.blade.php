@verbatim

<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Wisal connects hospital care, medical teams, patients, and families throughout the care journey.">

    <meta name="theme-color" content="#102a3b">

    <title>Wisal | وصال — Connected Care</title>

    <!-- Stylesheets -->
    <link rel="stylesheet" href="/wisal-site/assets/css/tokens.css">
    <link rel="stylesheet" href="/wisal-site/assets/css/main.css">
    <link rel="stylesheet" href="/wisal-site/assets/css/animation.css">
    <link rel="stylesheet" href="/wisal-site/assets/css/responsive.css">
    <link rel="stylesheet" href="/wisal-site/assets/css/rtl.css">

    <!-- JavaScript -->
    <script src="/wisal-site/assets/js/language.js" defer></script>
    <script src="/wisal-site/assets/js/main.js" defer></script>
    <script src="/wisal-site/assets/js/animation.js" defer></script>
</head>

<body>

    <!-- ==========================================
         HEADER & NAVIGATION
    =========================================== -->

    <header class="site-header" id="siteHeader">

        <nav class="navbar container" aria-label="Main navigation">

            <!-- Brand -->
            <a href="#home" class="brand" aria-label="Wisal Home">

                <span class="brand-symbol" aria-hidden="true">
                    <svg
                        class="wisal-logo-icon"
                        width="42"
                        height="42"
                        viewBox="0 0 64 64"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg">

                        <path
                            d="M8 18 L19 45 L32 24 L45 45 L56 18"
                            stroke="#54C7BC"
                            stroke-width="7"
                            stroke-linecap="round"
                            stroke-linejoin="round"/>

                        <path
                            d="M19 45 L32 24 L45 45"
                            stroke="#258C84"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-linejoin="round"/>

                        <circle
                            cx="32"
                            cy="12"
                            r="4"
                            fill="#54C7BC"/>
                    </svg>
                </span>

                <span class="brand-name">
                    <span class="brand-en">WISAL</span>
                    <span class="brand-ar">وصال</span>
                </span>

            </a>

            <!-- Mobile Menu Button -->
            <button
                class="menu-toggle"
                id="menuToggle"
                type="button"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="navLinks">

                <span></span>
                <span></span>
                <span></span>

            </button>

            <!-- Navigation Links -->
            <div class="nav-links" id="navLinks">

                <a href="#home"
                   class="nav-link active"
                   data-i18n="nav.home">
                    Home
                </a>

                <a href="#features"
                   class="nav-link"
                   data-i18n="nav.features">
                    Features
                </a>

                <a href="#journey"
                   class="nav-link"
                   data-i18n="nav.journey">
                    How It Works
                </a>

                <a href="#caremate"
                   class="nav-link"
                   data-i18n="nav.caremate">
                    CareMate
                </a>

                <a href="#about"
                   class="nav-link"
                   data-i18n="nav.about">
                    About
                </a>

                <!-- Navigation Actions -->
                <div class="mobile-actions">

                    <button
                        class="language-switch"
                        id="languageSwitch"
                        type="button"
                        aria-label="Switch language">

                        <span class="language-icon" aria-hidden="true">◎</span>
                        <span id="languageLabel">العربية</span>

                    </button>

                    <a href="#features"
                       class="nav-cta"
                       data-i18n="nav.explore">
                        Explore Wisal
                    </a>

                    <a href="/admin" class="nav-cta" style="background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.35);" data-i18n="nav.login">
                        Sign In
                    </a>

                </div>

            </div>

        </nav>

    </header>



    <main>

        <!-- ==========================================
             01 - HERO VIDEO
        =========================================== -->

        <section
            class="hero"
            id="home"
            aria-labelledby="heroTitle">

           




<!-- Background Video -->
<video
    class="hero-video"
    id="heroVideo"
    autoplay
    muted
    loop
    playsinline
    preload="metadata"
    aria-hidden="true">

    <source
        src="/wisal-site/assets/videos/herovideo.mp4"
        type="video/mp4">

</video>

<!-- Dark Overlay -->
<div class="hero-overlay"></div>

            <!-- Hero Content -->
            <div class="hero-content container">

                <div class="hero-eyebrow animate-rise">

                    <span class="eyebrow-line"></span>

                    <span data-i18n="hero.eyebrow">
                        THE FUTURE OF CONNECTED HEALTHCARE
                    </span>

                </div>

                <h1
                    class="hero-title animate-rise"
                    id="heroTitle"
                    data-i18n-html="hero.title">

                    Care Doesn't End<br>
                    <em>At the Hospital.</em>

                </h1>

                <p
                    class="hero-description animate-rise"
                    data-i18n="hero.description">

                    Connecting medical teams, patients, and families
                    through every step of the care journey —
                    from hospital admission to recovery at home.

                </p>

                <div class="hero-actions animate-rise">

                    <a href="#features" class="btn btn-primary">

                        <span data-i18n="hero.primary">
                            Discover Wisal
                        </span>

                        <span aria-hidden="true">↗</span>

                    </a>

                    <a href="#journey" class="btn btn-outline">

                        <span class="play-icon" aria-hidden="true">↗</span>

                        <span data-i18n="hero.secondary">
                            How It Works
                        </span>

                    </a>

                </div>

            </div>

            <!-- Bottom Hero Details -->
            <div class="hero-bottom">

                <div class="hero-bottom-inner container">

                    <span
                        class="hero-bottom-label"
                        data-i18n="hero.bottom">

                        HOSPITAL TO HOME. SEAMLESSLY.

                    </span>

                    <a
                        href="#intro"
                        class="scroll-indicator"
                        aria-label="Scroll to explore">

                        <span data-i18n="hero.scroll">
                            SCROLL TO EXPLORE
                        </span>

                        <span
                            class="scroll-line"
                            aria-hidden="true">
                        </span>

                    </a>

                </div>

            </div>

        </section>


        <!-- ==========================================
             02 - WELCOME TO WISAL
        =========================================== -->

        <section
            class="intro-section section-space"
            id="intro">

            <div class="container intro-layout">

                <div class="intro-heading reveal">

                    <span
                        class="section-label"
                        data-i18n="intro.label">

                        WELCOME TO WISAL

                    </span>

                    <h2 data-i18n="intro.title">
                        A Better Way to Stay Connected Through Care.
                    </h2>

                </div>

                <div class="intro-copy reveal">

                    <p data-i18n="intro.text">

                        Healthcare is a journey, not a single visit.
                        Wisal brings hospital teams, patients and families
                        together in one coordinated experience, helping
                        important care information follow the patient
                        from admission to recovery at home.

                    </p>

                    <a href="#features" class="text-link">

                        <span data-i18n="intro.link">
                            Explore our platform
                        </span>

                        <span aria-hidden="true">↗</span>

                    </a>

                </div>

            </div>

        </section>


        <!-- ==========================================
             03 - PLATFORM FEATURES
        =========================================== -->

        <section
            class="features-section section-space"
            id="features">

            <div class="container">

                <!-- Section Heading -->
                <div class="section-heading reveal">

                    <span
                        class="section-label"
                        data-i18n="features.label">

                        WHAT WE DO

                    </span>

                    <h2 data-i18n="features.title">
                        Connected Care, Thoughtfully Designed.
                    </h2>

                    <p data-i18n="features.description">

                        One platform supporting the people and processes
                        behind every stage of patient care.

                    </p>

                </div>


                <div class="feature-list">

                    <!-- FEATURE 01 -->
                    <article class="feature-row reveal">

                        <div class="feature-image-wrap">

                            <img
                                src="https://images.unsplash.com/photo-1538108149393-fbbd81895907?auto=format&fit=crop&w=1200&q=85"
                                alt="Modern hospital interior"
                                loading="lazy">

                            <span class="feature-number">
                                01 / 05
                            </span>

                        </div>

                        <div class="feature-copy">

                            <span
                                class="section-label"
                                data-i18n="feature1.label">

                                PATIENT COORDINATION

                            </span>

                            <h3 data-i18n="feature1.title">
                                Every Patient. One Connected Journey.
                            </h3>

                            <p data-i18n="feature1.text">

                                Organize patient profiles, admissions,
                                departments and care information so
                                hospital teams can work with clarity
                                and continuity.

                            </p>

                            <div class="feature-tags">

                                <span data-i18n="feature1.tag1">
                                    Patient Profiles
                                </span>

                                <span data-i18n="feature1.tag2">
                                    Admissions
                                </span>

                                <span data-i18n="feature1.tag3">
                                    Care Coordination
                                </span>

                            </div>

                        </div>

                    </article>


                    <!-- FEATURE 02 -->
                    <article class="feature-row reverse reveal">

                        <div class="feature-image-wrap">

                            <img
                                src="https://images.unsplash.com/photo-1559839734-2b71ea197ec2?auto=format&fit=crop&w=1200&q=85"
                                alt="Healthcare professional"
                                loading="lazy">

                            <span class="feature-number">
                                02 / 05
                            </span>

                        </div>

                        <div class="feature-copy">

                            <span
                                class="section-label"
                                data-i18n="feature2.label">

                                CLINICAL WORKFLOWS

                            </span>

                            <h3 data-i18n="feature2.title">
                                Helping Care Teams Work as One.
                            </h3>

                            <p data-i18n="feature2.text">

                                Keep nursing tasks, vital signs,
                                doctor instructions, medication
                                administration records and follow-up
                                appointments organized in one workflow.

                            </p>

                            <div class="feature-tags">

                                <span data-i18n="feature2.tag1">
                                    Nursing Tasks
                                </span>

                                <span data-i18n="feature2.tag2">
                                    Vital Signs
                                </span>

                                <span data-i18n="feature2.tag3">
                                    Doctor Orders
                                </span>

                            </div>

                        </div>

                    </article>


                    <!-- FEATURE 03 -->
                    <article class="feature-row reveal">

                        <div class="feature-image-wrap">

                            <img
                                src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=1200&q=85"
                                alt="Doctor discussing patient care"
                                loading="lazy">

                            <span class="feature-number">
                                03 / 05
                            </span>

                        </div>

                        <div class="feature-copy">

                            <span
                                class="section-label"
                                data-i18n="feature3.label">

                                SAFER TRANSITIONS

                            </span>

                            <h3 data-i18n="feature3.title">
                                Prepared for What Comes Next.
                            </h3>

                            <p data-i18n="feature3.text">

                                Bring discharge instructions,
                                follow-up visits, care reminders
                                and important notifications into
                                a clear plan for the next stage
                                of recovery.

                            </p>

                            <div class="feature-tags">

                                <span data-i18n="feature3.tag1">
                                    Discharge Plans
                                </span>

                                <span data-i18n="feature3.tag2">
                                    Appointments
                                </span>

                                <span data-i18n="feature3.tag3">
                                    Notifications
                                </span>

                            </div>

                        </div>

                    </article>


                    <!-- FEATURE 04 -->
                    <article class="feature-row reverse reveal">

                        <div class="feature-image-wrap">

                            <img
                                src="https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=1200&q=85"
                                alt="Patient receiving compassionate care"
                                loading="lazy">

                            <span class="feature-number">
                                04 / 05
                            </span>

                        </div>

                        <div class="feature-copy">

                            <span
                                class="section-label"
                                data-i18n="feature4.label">

                                PATIENT & FAMILY

                            </span>

                            <h3 data-i18n="feature4.title">
                                Because Recovery Is a Shared Journey.
                            </h3>

                            <p data-i18n="feature4.text">

                                Give patients and authorized family
                                members a clearer view of home-care
                                tasks, approved instructions and
                                recovery progress.

                            </p>

                            <div class="feature-tags">

                                <span data-i18n="feature4.tag1">
                                    Patient Portal
                                </span>

                                <span data-i18n="feature4.tag2">
                                    Family Access
                                </span>

                                <span data-i18n="feature4.tag3">
                                    CareMate
                                </span>

                            </div>

                        </div>

                    </article>


                    <!-- FEATURE 05 -->
                    <article class="feature-row reveal">

                        <div class="feature-image-wrap">

                            <img
                                src="https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&w=1200&q=85"
                                alt="Medical team reviewing information"
                                loading="lazy">

                            <span class="feature-number">
                                05 / 05
                            </span>

                        </div>

                        <div class="feature-copy">

                            <span
                                class="section-label"
                                data-i18n="feature5.label">

                                SMARTER INSIGHTS

                            </span>

                            <h3 data-i18n="feature5.title">
                                Meaningful Insights. Human Decisions.
                            </h3>

                            <p data-i18n="feature5.text">

                                Bring care trends, operational
                                reports and AI-assisted summaries
                                into view, supporting informed
                                decisions by authorized clinical teams.

                            </p>

                            <div class="feature-tags">

                                <span data-i18n="feature5.tag1">
                                    AI Care Insights
                                </span>

                                <span data-i18n="feature5.tag2">
                                    Dashboards
                                </span>

                                <span data-i18n="feature5.tag3">
                                    Reports
                                </span>

                            </div>

                        </div>

                    </article>

                </div>

            </div>

        </section>


        <!-- ==========================================
             04 - PATIENT JOURNEY
        =========================================== -->

        <section
            class="journey-section section-space"
            id="journey">

            <div class="container">

                <div class="section-heading reveal">

                    <span
                        class="section-label"
                        data-i18n="journey.label">

                        HOW WISAL WORKS

                    </span>

                    <h2 data-i18n="journey.title">
                        From Hospital to Home. Together.
                    </h2>

                    <p data-i18n="journey.text">
                        A connected experience across four important stages.
                    </p>

                </div>

                <div class="journey-grid">

                    <article class="journey-step reveal">

                        <span class="journey-number">01</span>

                        <h3 data-i18n="journey.step1">
                            Admission
                        </h3>

                        <p data-i18n="journey.desc1">
                            Organize the patient profile and hospital stay.
                        </p>

                    </article>

                    <article class="journey-step reveal">

                        <span class="journey-number">02</span>

                        <h3 data-i18n="journey.step2">
                            Hospital Care
                        </h3>

                        <p data-i18n="journey.desc2">
                            Coordinate clinical instructions,
                            nursing tasks and monitoring.
                        </p>

                    </article>

                    <article class="journey-step reveal">

                        <span class="journey-number">03</span>

                        <h3 data-i18n="journey.step3">
                            Discharge
                        </h3>

                        <p data-i18n="journey.desc3">
                            Prepare clear instructions and follow-up plans.
                        </p>

                    </article>

                    <article class="journey-step reveal">

                        <span class="journey-number">04</span>

                        <h3 data-i18n="journey.step4">
                            Home Recovery
                        </h3>

                        <p data-i18n="journey.desc4">
                            Support patients and families with ongoing care tasks.
                        </p>

                    </article>

                </div>

            </div>

        </section>


        <!-- ==========================================
             05 - CAREMATE
        =========================================== -->

        <section
            class="spotlight-section section-space"
            id="caremate">

            <div class="container spotlight-grid">

                <div class="spotlight-image reveal">

                    <img
                        src="https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=1200&q=85"
                        alt="Supportive patient care"
                        loading="lazy">

                </div>

                <div class="spotlight-copy reveal">

                    <span
                        class="section-label"
                        data-i18n="caremate.label">

                        MEET CAREMATE

                    </span>

                    <h2 data-i18n="caremate.title">
                        Care That Follows You Home.
                    </h2>

                    <p data-i18n="caremate.text">

                        Recovery continues beyond hospital walls.
                        CareMate helps patients and authorized family
                        members view home-care instructions,
                        coordinate tasks and track reported
                        completion in one supportive space.

                    </p>

                    <a href="#audience" class="text-link">

                        <span data-i18n="caremate.link">
                            Explore connected care
                        </span>

                        <span aria-hidden="true">↗</span>

                    </a>

                </div>

            </div>

        </section>


        <!-- ==========================================
             06 - AI CARE INSIGHTS
        =========================================== -->

        <section
            class="ai-section section-space"
            id="insights">

            <div class="container ai-grid">

                <div class="ai-copy reveal">

                    <span
                        class="section-label"
                        data-i18n="ai.label">

                        AI CARE INSIGHTS

                    </span>

                    <h2 data-i18n="ai.title">
                        Technology That Supports Better Conversations.
                    </h2>

                    <p data-i18n="ai.text">

                        Wisal explores AI-assisted analysis
                        of care trends and follow-up activity.
                        Insights are designed for professional
                        review, not automated diagnosis or
                        independent treatment decisions.

                    </p>

                </div>

                <div
                    class="insight-visual reveal"
                    aria-label="Illustrative care insights preview">

                    <div class="insight-top">

                        <span data-i18n="ai.preview">
                            Care Insights Preview
                        </span>

                        <span class="insight-dot"></span>

                    </div>

                    <div class="insight-bars" aria-hidden="true">

                        <span style="--bar:45%"></span>
                        <span style="--bar:62%"></span>
                        <span style="--bar:53%"></span>
                        <span style="--bar:78%"></span>
                        <span style="--bar:69%"></span>
                        <span style="--bar:88%"></span>
                        <span style="--bar:76%"></span>

                    </div>

                    <p data-i18n="ai.note">
                        Illustrative interface — not real patient data.
                    </p>

                </div>

            </div>

        </section>


        <!-- ==========================================
             07 - USER ROLES
        =========================================== -->

        <section
            class="audience-section section-space"
            id="audience">

            <div class="container">

                <div class="section-heading reveal">

                    <span
                        class="section-label"
                        data-i18n="audience.label">

                        BUILT FOR EVERY ROLE

                    </span>

                    <h2 data-i18n="audience.title">
                        One Platform. Different Perspectives.
                    </h2>

                </div>

                <div class="audience-grid">

                    <div class="audience-card reveal">

                        <span>01</span>

                        <h3 data-i18n="audience.admin">
                            Hospital Administration
                        </h3>

                    </div>

                    <div class="audience-card reveal">

                        <span>02</span>

                        <h3 data-i18n="audience.doctor">
                            Doctors
                        </h3>

                    </div>

                    <div class="audience-card reveal">

                        <span>03</span>

                        <h3 data-i18n="audience.nurse">
                            Nurses
                        </h3>

                    </div>

                    <div class="audience-card reveal">

                        <span>04</span>

                        <h3 data-i18n="audience.patient">
                            Patients & Families
                        </h3>

                    </div>

                </div>

            </div>

        </section>


        <!-- ==========================================
             08 - FINAL CALL TO ACTION
        =========================================== -->

        <section
            class="final-cta section-space"
            id="about">

            <div class="container reveal">

                <span
                    class="section-label"
                    data-i18n="cta.label">

                    THE WISAL EXPERIENCE

                </span>

                <h2 data-i18n="cta.title">
                    Better Connected. Better Cared For.
                </h2>

                <p data-i18n="cta.text">
                    Discover a more connected way to coordinate care.
                </p>

                <a href="#features" class="btn btn-primary">

                    <span data-i18n="cta.button">
                        Explore Wisal
                    </span>

                    <span aria-hidden="true">↗</span>

                </a>

            </div>

        </section>

    </main>


    <!-- ==========================================
         09 - FOOTER
    =========================================== -->

    <footer class="site-footer">

        <div class="container footer-inner">

            <div>

                <strong class="footer-brand">
                    WISAL <span>وصال</span>
                </strong>

                <p data-i18n="footer.tagline">
                    Connected Care, Every Step of the Way.
                </p>

            </div>

            <nav
                class="footer-links"
                aria-label="Footer navigation">

                <a href="#home" data-i18n="nav.home">
                    Home
                </a>

                <a href="#features" data-i18n="nav.features">
                    Features
                </a>

                <a href="#journey" data-i18n="nav.journey">
                    How It Works
                </a>

                <a href="#caremate" data-i18n="nav.caremate">
                    CareMate
                </a>

            </nav>

            <p
                class="footer-note"
                data-i18n="footer.note">

                Wisal — Concept demonstration. © 2026.

            </p>

        </div>

    </footer>

</body>
</html>


@endverbatim
