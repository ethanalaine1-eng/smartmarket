/**
 * Maseno SmartMarket — Client-side Enhancements & Validation
 */
document.addEventListener('DOMContentLoaded', () => {
    // Mobile navigation toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    // Avatar dropdown menu
    const avatarBtn = document.getElementById('avatarMenuBtn');
    const avatarDropdown = document.getElementById('avatarDropdown');
    if (avatarBtn && avatarDropdown) {
        avatarBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = avatarDropdown.classList.toggle('open');
            avatarBtn.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', () => {
            avatarDropdown.classList.remove('open');
            avatarBtn.setAttribute('aria-expanded', 'false');
        });
    }

    // Image upload live preview on listing form
    const imageInput = document.getElementById('productImageInput');
    const previewImg = document.getElementById('productImagePreview');
    if (imageInput && previewImg) {
        imageInput.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            if (file.size > 3 * 1024 * 1024) {
                alert('Image exceeds 3 MB limit. Please choose a smaller photo.');
                imageInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => {
                if (ev.target?.result) {
                    previewImg.src = ev.target.result;
                    previewImg.style.display = 'block';
                }
            };
            reader.readAsDataURL(file);
        });
    }

    // Modal handlers
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-open-modal');
            const modal = id ? document.getElementById(id) : null;
            if (modal) modal.classList.add('open');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal-backdrop');
            if (modal) modal.classList.remove('open');
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                backdrop.classList.remove('open');
            }
        });
    });

    // Auto-scroll message chat box to newest message
    const chatBox = document.getElementById('chatBox');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Client-side price validation
    const listingForm = document.getElementById('listingForm');
    if (listingForm) {
        listingForm.addEventListener('submit', (e) => {
            const price = parseFloat(listingForm.querySelector('[name="price"]')?.value || '0');
            if (Number.isNaN(price) || price <= 0) {
                e.preventDefault();
                alert('Please enter a valid price greater than 0 KES.');
            }
        });
    }
});
