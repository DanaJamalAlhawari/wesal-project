
/* ==========================================
   WISAL | MAIN JAVASCRIPT
   FINAL VERSION
========================================== */

document.addEventListener("DOMContentLoaded", () => {

    /* ======================================
       01 - ELEMENTS
    ====================================== */

    const header = document.getElementById("siteHeader");
    const menuToggle = document.getElementById("menuToggle");
    const navLinks = document.getElementById("navLinks");

    const navigationLinks = document.querySelectorAll(
        ".nav-link"
    );

    const mobileBreakpoint = 900;

    if (!header) return;

    /* ======================================
       02 - LANGUAGE HELPERS
    ====================================== */

    function isArabic() {
        return document.documentElement.lang
            .toLowerCase()
            .startsWith("ar");
    }

    function getMenuLabel(isOpen) {
        if (isArabic()) {
            return isOpen
                ? "إغلاق قائمة التنقل"
                : "فتح قائمة التنقل";
        }

        return isOpen
            ? "Close navigation menu"
            : "Open navigation menu";
    }

    /* ======================================
       03 - HEADER SCROLL EFFECT
    ====================================== */

    function updateHeader() {
        header.classList.toggle(
            "scrolled",
            window.scrollY > 40
        );
    }

    /* ======================================
       04 - MOBILE MENU STATE
    ====================================== */

    function isMenuOpen() {
        return Boolean(
            navLinks &&
            navLinks.classList.contains("open")
        );
    }

    function updateMenuAccessibility() {
        if (!menuToggle) return;

        const opened = isMenuOpen();

        menuToggle.setAttribute(
            "aria-expanded",
            String(opened)
        );

        menuToggle.setAttribute(
            "aria-label",
            getMenuLabel(opened)
        );

        if (navLinks) {
            if (window.innerWidth <= mobileBreakpoint) {
                navLinks.setAttribute(
                    "aria-hidden",
                    String(!opened)
                );

                if ("inert" in navLinks) {
                    navLinks.inert = !opened;
                }
            } else {
                navLinks.removeAttribute("aria-hidden");

                if ("inert" in navLinks) {
                    navLinks.inert = false;
                }
            }
        }
    }

    function openMenu() {
        if (!menuToggle || !navLinks) return;

        navLinks.classList.add("open");
        header.classList.add("menu-open");

        document.body.style.overflow = "hidden";

        updateMenuAccessibility();
    }

    function closeMenu(returnFocus = false) {
        if (!menuToggle || !navLinks) return;

        const wasOpen = isMenuOpen();

        navLinks.classList.remove("open");
        header.classList.remove("menu-open");

        document.body.style.overflow = "";

        updateMenuAccessibility();

        if (returnFocus && wasOpen) {
            menuToggle.focus();
        }
    }

    function toggleMenu() {
        if (isMenuOpen()) {
            closeMenu();
        } else {
            openMenu();
        }
    }

    /* ======================================
       05 - MOBILE MENU EVENTS
    ====================================== */

    if (menuToggle && navLinks) {

        menuToggle.addEventListener(
            "click",
            toggleMenu
        );

        /* Close using Escape */

        document.addEventListener(
            "keydown",
            (event) => {

                if (
                    event.key === "Escape" &&
                    isMenuOpen()
                ) {
                    closeMenu(true);
                }
            }
        );

        /* Close when clicking outside */

        document.addEventListener(
            "click",
            (event) => {

                if (!isMenuOpen()) return;

                const clickedInsideMenu =
                    navLinks.contains(event.target);

                const clickedToggle =
                    menuToggle.contains(event.target);

                if (
                    !clickedInsideMenu &&
                    !clickedToggle
                ) {
                    closeMenu();
                }
            }
        );

        /* Close when switching to desktop */

        window.addEventListener(
            "resize",
            () => {

                if (
                    window.innerWidth >
                    mobileBreakpoint
                ) {
                    closeMenu();
                } else {
                    updateMenuAccessibility();
                }
            }
        );
    }

    /* ======================================
       06 - NAVIGATION LINKS
    ====================================== */

    navigationLinks.forEach((link) => {

        link.addEventListener(
            "click",
            () => {

                closeMenu();
            }
        );
    });

    /* ======================================
       07 - ACTIVE SECTION TRACKING
    ====================================== */

    const sectionLinks = Array.from(
        navigationLinks
    ).filter((link) => {

        const href = link.getAttribute("href");

        return (
            href &&
            href.startsWith("#") &&
            href.length > 1
        );
    });

    const sections = sectionLinks
        .map((link) => {

            const href = link.getAttribute("href");
            const sectionId = href.slice(1);

            return document.getElementById(
                sectionId
            );
        })
        .filter(Boolean);

    function setActiveNavigation(sectionId) {

        sectionLinks.forEach((link) => {

            const target =
                link.getAttribute("href");

            const isActive =
                target === "#" + sectionId;

            link.classList.toggle(
                "active",
                isActive
            );

            if (isActive) {
                link.setAttribute(
                    "aria-current",
                    "location"
                );
            } else {
                link.removeAttribute(
                    "aria-current"
                );
            }
        });
    }

    function updateActiveSection() {

        if (!sections.length) return;

        const scrollPosition =
            window.scrollY + 160;

        let currentSection = null;

        sections.forEach((section) => {

            if (
                section.offsetTop <=
                scrollPosition
            ) {
                currentSection = section;
            }
        });

        if (currentSection) {
            setActiveNavigation(
                currentSection.id
            );
        }
    }

    /* ======================================
       08 - LANGUAGE CHANGE SUPPORT
    ====================================== */

    const languageObserver =
        new MutationObserver(() => {

            updateMenuAccessibility();
        });

    languageObserver.observe(
        document.documentElement,
        {
            attributes: true,
            attributeFilter: ["lang", "dir"]
        }
    );

    /* ======================================
       09 - SCROLL EVENTS
    ====================================== */

    let scrollTicking = false;

    function handleScroll() {

        if (scrollTicking) return;

        scrollTicking = true;

        window.requestAnimationFrame(() => {

            updateHeader();
            updateActiveSection();

            scrollTicking = false;
        });
    }

    window.addEventListener(
        "scroll",
        handleScroll,
        { passive: true }
    );

    /* ======================================
       10 - INITIALIZE
    ====================================== */

    updateHeader();
    updateMenuAccessibility();
    updateActiveSection();

});

/* ==========================================
   END OF WISAL MAIN.JS
========================================== */
