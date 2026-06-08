document.addEventListener('DOMContentLoaded', function() {
    const burgerBtn = document.getElementById('burgerBtn');
    const mobileAside = document.getElementById('mobileAside');
    const closeAsideBtn = document.getElementById('closeAsideBtn');
    const asideOverlay = document.getElementById('asideOverlay');
    const langSelector = document.getElementById('langSelector');
    const langBtn = langSelector ? langSelector.querySelector('.lang-btn') : null;
    const langDropdown = langSelector ? langSelector.querySelector('.lang-dropdown') : null;
    const faqToggle = document.getElementById('faqToggle');
    const faqContent = document.getElementById('faqContent');
    const btnReservation = document.querySelector('.btn-reservation');
    const welcomeText = document.querySelector('.welcome-banner p');

    function toggleAside() {
        if (!mobileAside || !asideOverlay) return;
        mobileAside.classList.toggle('open');
        asideOverlay.classList.toggle('open');
        document.body.classList.toggle('no-scroll');
    }

    if (burgerBtn && closeAsideBtn && asideOverlay) {
        burgerBtn.addEventListener('click', toggleAside);
        closeAsideBtn.addEventListener('click', toggleAside);
        asideOverlay.addEventListener('click', toggleAside);
    }

    if (langBtn && langDropdown) {
        const translations = {
            fr: {
                about: "À Propos", services: "Services", real: "Réalisation",
                welcome: "Bienvenue sur le site de ID Baali !", reserve: "Faire une réservation"
            },
            en: {
                about: "About Us", services: "Services", real: "Projects",
                welcome: "Welcome to ID Baali's website!", reserve: "Book an appointment"
            },
            de: {
                about: "Über uns", services: "Dienstleistungen", real: "Projekte",
                welcome: "Willkommen auf der Website von ID Baali!", reserve: "Einen Termin buchen"
            }
        };

        langBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            langSelector.classList.toggle('open');
        });

        document.addEventListener('click', function() {
            if (langSelector) langSelector.classList.remove('open');
        });

        langDropdown.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const lang = this.getAttribute('data-lang');
                const selection = translations[lang];

                if (!selection) return;

                if (welcomeText) {
                    welcomeText.textContent = selection.welcome;
                }
                if (btnReservation) {
                    btnReservation.textContent = selection.reserve;
                }

                document.querySelectorAll('.nav-list li:nth-child(1) a').forEach(el => el.textContent = selection.about);
                document.querySelectorAll('.nav-list li:nth-child(2) a').forEach(el => el.textContent = selection.services);
                document.querySelectorAll('.nav-list li:nth-child(3) a').forEach(el => el.textContent = selection.real);

                langBtn.innerHTML = `${lang.toUpperCase()} <span class="arrow-down"></span>`;
                langDropdown.querySelectorAll('a').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });
    }

    if (faqToggle && faqContent) {
        faqToggle.addEventListener('click', function() {
            this.classList.toggle('active');
            if (faqContent.style.maxHeight) {
                faqContent.style.maxHeight = null;
            } else {
                faqContent.style.maxHeight = faqContent.scrollHeight + "px";
            }
        });
    }

    if (btnReservation) {
        btnReservation.addEventListener('click', function(e) {
            e.preventDefault();
            // Check if user is authenticated by looking for the logout link
            const logoutLink = document.querySelector('.logout-link');
            if (!logoutLink) {
                // User is not authenticated, show login modal
                const loginModal = document.getElementById('loginModal');
                if (loginModal) {
                    loginModal.classList.add('active');
                }
            } else {
                // User is authenticated, redirect to reservation
                window.location.href = '/reservation';
            }
        });
    }

    const userIcon = document.querySelector('.user-icon');
    const loginModal = document.getElementById('loginModal');
    const closeLogin = document.getElementById('closeLogin');

    if (userIcon && loginModal) {
        userIcon.addEventListener('click', (e) => {
            e.preventDefault();
            loginModal.classList.add('active');
        });
    }

    if (closeLogin && loginModal) {
        closeLogin.addEventListener('click', () => {
            loginModal.classList.remove('active');
        });
    }

    window.addEventListener('click', (e) => {
        if (loginModal && e.target === loginModal) {
            loginModal.classList.remove('active');
        }
    });

    const flashAlerts = document.querySelectorAll('#flash-messages .alert');
    if (flashAlerts.length) {
        flashAlerts.forEach((alert) => {
            const closeButton = alert.querySelector('.alert-close');
            const dismiss = () => {
                alert.classList.add('hide');
            };

            if (closeButton) {
                closeButton.addEventListener('click', dismiss);
            }

            alert.addEventListener('transitionend', (event) => {
                if (event.propertyName === 'opacity' && alert.classList.contains('hide')) {
                    alert.remove();
                }
            });

            // Note: Auto-dismiss timeout is removed to "conserver" (keep) the flash message
            // on screen until the user manually closes it, per the user's explicit request.
        });
    }

    // Custom Confirmation Modal helper
    window.showCustomConfirm = function(title, text, onConfirm) {
        const modal = document.getElementById('confirmModal');
        const modalTitle = document.getElementById('confirmModalTitle');
        const modalText = document.getElementById('confirmModalText');
        const btnCancel = document.getElementById('confirmModalCancel');
        const btnConfirm = document.getElementById('confirmModalConfirm');

        if (!modal) return;

        modalTitle.textContent = title;
        modalText.textContent = text;

        modal.classList.add('active');
        setTimeout(() => modal.classList.add('visible'), 10);

        const closeModal = () => {
            modal.classList.remove('visible');
            setTimeout(() => modal.classList.remove('active'), 300);
        };

        const handleConfirm = () => {
            onConfirm();
            closeModal();
            cleanup();
        };

        const handleCancel = () => {
            closeModal();
            cleanup();
        };

        const cleanup = () => {
            btnConfirm.removeEventListener('click', handleConfirm);
            btnCancel.removeEventListener('click', handleCancel);
        };

        btnConfirm.addEventListener('click', handleConfirm);
        btnCancel.addEventListener('click', handleCancel);
    };
});
