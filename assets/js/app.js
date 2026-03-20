document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-announcement-bar]').forEach((bar) => {
        const track = bar.querySelector('[data-announcement-track]');
        const template = track?.querySelector('.announcement-sequence');
        if (!track || !template) {
            return;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let offset = 0;
        let baseWidth = 0;
        let frameId = 0;
        let lastTime = 0;
        let isPaused = false;

        const rebuildTrack = () => {
            const baseSequence = template.cloneNode(true);
            track.innerHTML = '';
            track.appendChild(baseSequence);

            let safety = 0;
            while (track.scrollWidth < bar.clientWidth * 2 && safety < 8) {
                const clone = template.cloneNode(true);
                clone.setAttribute('aria-hidden', 'true');
                track.appendChild(clone);
                safety += 1;
            }

            const trailingClone = template.cloneNode(true);
            trailingClone.setAttribute('aria-hidden', 'true');
            track.appendChild(trailingClone);

            baseWidth = baseSequence.getBoundingClientRect().width;
            offset = 0;
            track.style.transform = 'translateX(0)';
        };

        const step = (time) => {
            if (!lastTime) {
                lastTime = time;
            }

            const delta = (time - lastTime) / 1000;
            lastTime = time;

            if (!isPaused && !reducedMotion.matches && baseWidth > 0) {
                offset += 56 * delta;
                if (offset >= baseWidth) {
                    offset -= baseWidth;
                }
                track.style.transform = `translateX(-${offset}px)`;
            }

            frameId = window.requestAnimationFrame(step);
        };

        rebuildTrack();
        frameId = window.requestAnimationFrame(step);

        bar.addEventListener('mouseenter', () => {
            isPaused = true;
        });
        bar.addEventListener('mouseleave', () => {
            isPaused = false;
        });
        bar.addEventListener('focusin', () => {
            isPaused = true;
        });
        bar.addEventListener('focusout', () => {
            isPaused = false;
        });

        window.addEventListener('resize', () => {
            offset = 0;
            lastTime = 0;
            rebuildTrack();
        });

        reducedMotion.addEventListener('change', () => {
            offset = 0;
            lastTime = 0;
            track.style.transform = 'translateX(0)';
        });

        window.addEventListener('beforeunload', () => {
            window.cancelAnimationFrame(frameId);
        });
    });

    const mobileToggle = document.querySelector('[data-mobile-toggle]');
    const mobileNav = document.querySelector('[data-mobile-nav]');
    if (mobileToggle && mobileNav) {
        const closeMobileNav = () => {
            mobileNav.classList.remove('is-open');
            document.body.classList.remove('site-nav-open');
            mobileToggle.setAttribute('aria-expanded', 'false');
        };

        const openMobileNav = () => {
            mobileNav.classList.add('is-open');
            document.body.classList.add('site-nav-open');
            mobileToggle.setAttribute('aria-expanded', 'true');
        };

        mobileToggle.addEventListener('click', () => {
            if (mobileNav.classList.contains('is-open')) {
                closeMobileNav();
                return;
            }

            openMobileNav();
        });

        document.addEventListener('click', (event) => {
            if (window.innerWidth > 920 || !mobileNav.classList.contains('is-open')) {
                return;
            }

            if (mobileNav.contains(event.target) || mobileToggle.contains(event.target)) {
                return;
            }

            closeMobileNav();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeMobileNav();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 920) {
                closeMobileNav();
            }
        });
    }

    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminNavToggle = document.querySelector('[data-admin-nav-toggle]');
    const adminNavClose = document.querySelector('[data-admin-nav-close]');
    if (adminSidebar && adminNavToggle) {
        const toggleAdminNav = (isOpen) => {
            adminSidebar.classList.toggle('is-open', isOpen);
            document.body.classList.toggle('admin-nav-open', isOpen);
        };
        adminNavToggle.addEventListener('click', () => {
            toggleAdminNav(!adminSidebar.classList.contains('is-open'));
        });
        adminNavClose?.addEventListener('click', () => toggleAdminNav(false));
        window.addEventListener('resize', () => {
            if (window.innerWidth > 920) {
                toggleAdminNav(false);
            }
        });
    }

    const searchModal = document.querySelector('[data-search-modal]');
    const openSearch = document.querySelector('[data-open-search]');
    const closeSearch = document.querySelector('[data-close-search]');
    const searchInput = document.querySelector('[data-search-input]');
    const searchResults = document.querySelector('[data-search-results]');
    const searchIndex = Array.isArray(window.siteSearchIndex) ? window.siteSearchIndex : [];

    if (openSearch && searchModal) {
        openSearch.addEventListener('click', () => {
            searchModal.hidden = false;
            setTimeout(() => searchInput?.focus(), 50);
        });
    }
    if (closeSearch && searchModal) {
        closeSearch.addEventListener('click', () => {
            searchModal.hidden = true;
        });
    }
    if (searchModal) {
        searchModal.addEventListener('click', (event) => {
            if (event.target === searchModal) {
                searchModal.hidden = true;
            }
        });
    }
    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            const keyword = searchInput.value.trim().toLowerCase();
            if (keyword.length < 2) {
                searchResults.innerHTML = '';
                return;
            }
            const matches = searchIndex
                .filter((item) => item.title.toLowerCase().includes(keyword))
                .slice(0, 6);
            searchResults.innerHTML = matches.map((item) => `<a href="${item.url}"><strong>${item.title}</strong><div>${item.price}</div></a>`).join('');
        });
    }

    document.querySelectorAll('[data-hero-slider]').forEach((slider) => {
        const track = slider.querySelector('[data-hero-track]');
        const slides = slider.querySelectorAll('[data-hero-slide]');
        const prev = slider.querySelector('[data-hero-prev]');
        const next = slider.querySelector('[data-hero-next]');
        const dots = slider.querySelectorAll('[data-hero-dot]');
        if (!track || slides.length <= 1) {
            return;
        }
        let index = 0;
        let autoplayId = null;

        const syncDots = () => {
            dots.forEach((dot, dotIndex) => {
                dot.classList.toggle('is-active', dotIndex === index);
            });
        };

        const goTo = (newIndex) => {
            index = (newIndex + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
            syncDots();
        };

        const startAutoplay = () => {
            window.clearInterval(autoplayId);
            autoplayId = window.setInterval(() => goTo(index + 1), 4500);
        };

        const stopAutoplay = () => {
            window.clearInterval(autoplayId);
        };

        prev?.addEventListener('click', () => goTo(index - 1));
        next?.addEventListener('click', () => goTo(index + 1));
        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const nextIndex = Number.parseInt(dot.dataset.slideIndex || '0', 10);
                goTo(Number.isNaN(nextIndex) ? 0 : nextIndex);
                startAutoplay();
            });
        });
        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);
        slider.addEventListener('focusin', stopAutoplay);
        slider.addEventListener('focusout', startAutoplay);
        syncDots();
        startAutoplay();
    });

    document.querySelectorAll('[data-faq-item]').forEach((item) => {
        const button = item.querySelector('[data-faq-trigger]');
        button?.addEventListener('click', () => {
            item.classList.toggle('is-open');
        });
    });

    document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
        const mainImage = gallery.querySelector('[data-product-main-image]');
        const thumbs = gallery.querySelectorAll('[data-product-thumb]');
        if (!mainImage || thumbs.length === 0) {
            return;
        }

        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                const nextSrc = thumb.dataset.imageSrc || '';
                if (nextSrc === '') {
                    return;
                }

                mainImage.src = nextSrc;
                thumbs.forEach((item) => item.classList.remove('is-active'));
                thumb.classList.add('is-active');
            });
        });
    });

    document.querySelectorAll('[data-quantity-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        const decrease = stepper.querySelector('[data-quantity-action="decrease"]');
        const increase = stepper.querySelector('[data-quantity-action="increase"]');
        if (!input || !decrease || !increase) {
            return;
        }

        const min = Number.parseFloat(input.min || '0');
        const step = Number.parseFloat(input.step || '1');
        const resolvedMin = Number.isNaN(min) ? 0 : min;
        const resolvedStep = Number.isNaN(step) || step <= 0 ? 1 : step;

        const setValue = (nextValue) => {
            const safeValue = Math.max(resolvedMin, nextValue);
            input.value = String(Number.isInteger(safeValue) ? safeValue : Number(safeValue.toFixed(2)));
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        decrease.addEventListener('click', () => {
            const current = Number.parseFloat(input.value || String(resolvedMin));
            const nextValue = (Number.isNaN(current) ? resolvedMin : current) - resolvedStep;
            setValue(nextValue);
        });

        increase.addEventListener('click', () => {
            const current = Number.parseFloat(input.value || String(resolvedMin));
            const nextValue = (Number.isNaN(current) ? resolvedMin : current) + resolvedStep;
            setValue(nextValue);
        });

        input.addEventListener('blur', () => {
            const current = Number.parseFloat(input.value || String(resolvedMin));
            setValue(Number.isNaN(current) ? resolvedMin : current);
        });
    });

    const backTop = document.querySelector('[data-back-top]');
    if (backTop) {
        window.addEventListener('scroll', () => {
            backTop.style.display = window.scrollY > 180 ? 'block' : 'none';
        });
        backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    document.querySelectorAll('[data-sortable-sections]').forEach((list) => {
        let dragged = null;
        const hiddenInput = document.querySelector('[data-section-order-input]');
        const updatePayload = () => {
            if (!hiddenInput) {
                return;
            }
            hiddenInput.value = [...list.querySelectorAll('.sortable-item')]
                .map((node) => node.dataset.id)
                .join(',');
        };
        list.querySelectorAll('.sortable-item').forEach((item) => {
            item.draggable = true;
            item.addEventListener('dragstart', () => {
                dragged = item;
            });
            item.addEventListener('dragover', (event) => {
                event.preventDefault();
            });
            item.addEventListener('drop', (event) => {
                event.preventDefault();
                if (!dragged || dragged === item) {
                    return;
                }
                const rect = item.getBoundingClientRect();
                const next = (event.clientY - rect.top) > (rect.height / 2);
                item.parentNode.insertBefore(dragged, next ? item.nextSibling : item);
                updatePayload();
            });
        });
        updatePayload();
    });

    document.querySelectorAll('[data-wysiwyg]').forEach((wrapper) => {
        const editor = wrapper.querySelector('.wysiwyg-editor');
        const input = wrapper.querySelector('textarea');
        if (!editor || !input) {
            return;
        }
        editor.innerHTML = input.value;
        editor.addEventListener('input', () => {
            input.value = editor.innerHTML;
        });
    });

    document.querySelectorAll('[data-product-autofill-form]').forEach((form) => {
        const titleInput = form.querySelector('[data-product-title]');
        const collectionSelect = form.querySelector('[data-product-collection]');
        const productTypeInput = form.querySelector('[data-product-type]');
        const handleInput = form.querySelector('[data-product-handle]');
        const excerptInput = form.querySelector('[data-product-excerpt]');
        const descriptionInput = form.querySelector('[data-product-description]');
        const descriptionEditor = form.querySelector('[data-product-description-editor]');
        const sortInput = form.querySelector('[data-product-sort]');
        const trigger = form.querySelector('[data-product-autofill-trigger]');
        const isNewForm = (form.dataset.formMode || 'new') === 'new';

        if (!titleInput || !collectionSelect) {
            return;
        }

        const slugify = (value) => value
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

        const getCollectionMeta = () => {
            const option = collectionSelect.options[collectionSelect.selectedIndex];
            if (!option) {
                return {
                    title: 'SHESH FOREVER collection',
                    description: '',
                    defaultType: 'Women Wear',
                };
            }

            return {
                title: option.dataset.title || option.textContent || 'SHESH FOREVER collection',
                description: option.dataset.description || '',
                defaultType: option.dataset.defaultType || 'Women Wear',
            };
        };

        const escapeHtml = (value) => value
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const buildExcerpt = (title, collection) => {
            const cleanTitle = title.trim();
            if (cleanTitle === '') {
                return '';
            }

            const collectionTitle = collection.title || 'SHESH FOREVER collection';
            const collectionDescription = collection.description.trim();
            const sentence = `${cleanTitle} by SHESH FOREVER is part of our ${collectionTitle} edit.`;
            const supporting = collectionDescription !== ''
                ? collectionDescription
                : 'Designed for polished day-to-evening styling with a confident women wear feel.';

            return `<p>${escapeHtml(`${sentence} ${supporting}`)}</p>`;
        };

        const buildDescription = (title, collection, excerptHtml) => {
            const cleanTitle = title.trim();
            if (cleanTitle === '') {
                return '';
            }

            const plainExcerpt = excerptHtml
                .replace(/<[^>]+>/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            const collectionTitle = collection.title || 'SHESH FOREVER collection';
            const collectionDescription = collection.description.trim();
            const firstParagraph = plainExcerpt !== ''
                ? plainExcerpt
                : `${cleanTitle} is curated by SHESH FOREVER for standout styling and easy wearability.`;
            const secondParagraph = collectionDescription !== ''
                ? collectionDescription
                : `This ${collectionTitle.toLowerCase()} piece is ideal for customers looking for elevated detail, clean silhouettes and versatile event dressing.`;

            return `<p>${escapeHtml(firstParagraph)}</p><p>${escapeHtml(secondParagraph)}</p>`;
        };

        const shouldAutofill = (field, force = false) => {
            if (!field) {
                return false;
            }

            if (force) {
                return true;
            }

            return field.value.trim() === '' || field.dataset.autofilled === '1';
        };

        const syncDescriptionEditor = () => {
            if (descriptionEditor && descriptionInput) {
                descriptionEditor.innerHTML = descriptionInput.value;
            }
        };

        const applyAutofill = (force = false) => {
            const title = titleInput.value.trim();
            const collection = getCollectionMeta();

            if (handleInput && shouldAutofill(handleInput, force)) {
                handleInput.value = slugify(title);
                handleInput.dataset.autofilled = '1';
            }

            if (productTypeInput && shouldAutofill(productTypeInput, force)) {
                productTypeInput.value = collection.defaultType;
                productTypeInput.dataset.autofilled = '1';
            }

            if (excerptInput && shouldAutofill(excerptInput, force)) {
                excerptInput.value = buildExcerpt(title, collection);
                excerptInput.dataset.autofilled = '1';
            }

            if (descriptionInput && shouldAutofill(descriptionInput, force)) {
                descriptionInput.value = buildDescription(title, collection, excerptInput ? excerptInput.value : '');
                descriptionInput.dataset.autofilled = '1';
                syncDescriptionEditor();
            }

            if (sortInput && isNewForm && shouldAutofill(sortInput, force)) {
                sortInput.value = sortInput.dataset.nextSort || sortInput.value;
                sortInput.dataset.autofilled = '1';
            }
        };

        [productTypeInput, handleInput, excerptInput, descriptionInput, sortInput].forEach((field) => {
            field?.addEventListener('input', () => {
                field.dataset.autofilled = '0';
            });
        });

        descriptionEditor?.addEventListener('input', () => {
            if (descriptionInput) {
                descriptionInput.dataset.autofilled = '0';
            }
        });

        titleInput.addEventListener('input', () => {
            if (isNewForm) {
                applyAutofill(false);
            }
        });
        collectionSelect.addEventListener('change', () => {
            if (isNewForm) {
                applyAutofill(false);
            }
        });
        trigger?.addEventListener('click', () => applyAutofill(true));

        if (isNewForm) {
            applyAutofill(false);
        }
    });
});
