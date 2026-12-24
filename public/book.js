(() => {
    const stage = document.querySelector('[data-book-reader]');
    if (!stage) {
        return;
    }

    stage.classList.remove('no-book-js');

    const bookId = stage.dataset.bookId || '0';
    const bookTitle = stage.dataset.bookTitle || '';
    const bookUrl = stage.dataset.bookUrl || window.location.pathname;
    const spread = stage.querySelector('[data-book-spread]');
    const pages = [...stage.querySelectorAll('[data-book-page]')];
    const totalPages = pages.length;
    if (totalPages === 0) {
        return;
    }

    const prevButtons = [...stage.querySelectorAll('[data-book-prev]')];
    const nextButtons = [...stage.querySelectorAll('[data-book-next]')];
    const statusLabels = [...stage.querySelectorAll('[data-book-status]')];
    const progressFill = stage.querySelector('[data-book-progress]');
    const dotsWrap = stage.querySelector('[data-book-dots]');
    const tocToggle = stage.querySelector('[data-book-toc-toggle]');
    const tocPopover = stage.querySelector('[data-book-toc-popover]');
    const tocJumpButtons = [...stage.querySelectorAll('[data-book-goto]')];
    const bookmarkButtons = [...stage.querySelectorAll('[data-book-bookmark]')];
    const themeButtons = [...stage.querySelectorAll('[data-book-theme]')];
    const fontButtons = [...stage.querySelectorAll('[data-book-font]')];
    const focusButton = stage.querySelector('[data-book-focus]');
    const resumeBanner = stage.querySelector('[data-book-resume]');
    const resumeText = stage.querySelector('[data-book-resume-text]');
    const resumeGo = stage.querySelector('[data-book-resume-go]');
    const resumeDismiss = stage.querySelector('[data-book-resume-dismiss]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const spreadMedia = window.matchMedia('(min-width: 921px)');

    const STORE_KEY_BOOKMARK = `lisiere_bookmark_${bookId}`;
    const STORE_KEY_LAST = 'lisiere_last_book';
    const STORE_KEY_PREFS = 'lisiere_reader_prefs';

    let currentIndex = 0; // 0-indexed page; always even in 2-page spread mode
    let isSpread = spreadMedia.matches;
    let isFlipping = false;

    const readJson = (key) => {
        try {
            const raw = localStorage.getItem(key);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    };

    const writeJson = (key, value) => {
        try {
            localStorage.setItem(key, JSON.stringify(value));
        } catch {
            // Storage may be unavailable in private browsing.
        }
    };

    const prefs = { theme: 'paper', fontScale: 1, ...(readJson(STORE_KEY_PREFS) || {}) };

    const applyPrefs = () => {
        stage.dataset.theme = prefs.theme;
        stage.style.setProperty('--book-font-scale', String(prefs.fontScale));
        themeButtons.forEach((btn) => {
            const active = btn.dataset.bookTheme === prefs.theme;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        writeJson(STORE_KEY_PREFS, prefs);
    };

    const getSavedBookmark = () => {
        const data = readJson(STORE_KEY_BOOKMARK);
        return data && Number.isInteger(data.page) ? Math.min(Math.max(1, data.page), totalPages) : null;
    };

    const updateBookmarkUi = () => {
        const saved = getSavedBookmark();
        const visibleStart = currentIndex + 1;
        const visibleEnd = isSpread ? Math.min(currentIndex + 2, totalPages) : visibleStart;
        const onSaved = saved !== null && saved >= visibleStart && saved <= visibleEnd;

        bookmarkButtons.forEach((btn) => {
            btn.classList.toggle('is-saved', onSaved);
            btn.setAttribute('aria-pressed', onSaved ? 'true' : 'false');
            const label = btn.querySelector('[data-bookmark-label]');
            if (label) {
                label.textContent = onSaved ? `Page ${saved} marquée` : 'Marquer cette page';
            }
            btn.title = onSaved
                ? `Marque-page enregistré (page ${saved})`
                : 'Enregistrer un marque-page ici';
        });
    };

    const normalizeIndex = (idx) => {
        let clamped = Math.max(0, Math.min(idx, totalPages - 1));
        if (isSpread && clamped % 2 === 1) {
            clamped -= 1;
        }
        return clamped;
    };

    const buildDots = () => {
        if (!dotsWrap) {
            return;
        }
        dotsWrap.innerHTML = '';
        const step = isSpread ? 2 : 1;
        for (let i = 0; i < totalPages; i += step) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'book-dot';
            const label = isSpread && i + 1 < totalPages
                ? `Aller aux pages ${i + 1} et ${i + 2}`
                : `Aller à la page ${i + 1}`;
            btn.setAttribute('aria-label', label);
            btn.dataset.dotIndex = String(i);
            btn.addEventListener('click', () => goToIndex(i));
            dotsWrap.appendChild(btn);
        }
    };

    const triggerFlipAnimation = (direction) => {
        if (!isSpread || reducedMotion.matches) {
            return;
        }
        const leaf = document.createElement('div');
        leaf.className = `book-flip-leaf ${direction}`;
        leaf.setAttribute('aria-hidden', 'true');
        spread.appendChild(leaf);
        window.setTimeout(() => leaf.remove(), 600);
    };

    const render = (direction = null) => {
        currentIndex = normalizeIndex(currentIndex);
        const rightIndex = isSpread && currentIndex + 1 < totalPages ? currentIndex + 1 : null;

        pages.forEach((page, i) => {
            const visible = i === currentIndex || i === rightIndex;
            page.hidden = !visible;
            page.classList.remove('is-left', 'is-right', 'is-entering');
            if (visible) {
                if (isSpread) {
                    page.classList.add(i === currentIndex ? 'is-left' : 'is-right');
                }
                if (direction) {
                    // Force reflow so subtle fade plays on each turn.
                    void page.offsetWidth;
                    page.classList.add('is-entering');
                }
                page.scrollTop = 0;
            }
        });

        const firstPageNum = currentIndex + 1;
        const lastPageNum = rightIndex !== null ? rightIndex + 1 : firstPageNum;
        const status = rightIndex !== null
            ? `Pages ${firstPageNum}–${lastPageNum} sur ${totalPages}`
            : `Page ${firstPageNum} sur ${totalPages}`;
        statusLabels.forEach((el) => { el.textContent = status; });

        const percent = Math.round((lastPageNum / totalPages) * 100);
        if (progressFill) {
            progressFill.style.width = `${percent}%`;
        }

        const atStart = currentIndex <= 0;
        const atEnd = lastPageNum >= totalPages;
        prevButtons.forEach((btn) => { btn.disabled = atStart; });
        nextButtons.forEach((btn) => { btn.disabled = atEnd; });

        if (dotsWrap) {
            [...dotsWrap.children].forEach((dot) => {
                dot.classList.toggle('is-active', Number(dot.dataset.dotIndex) === currentIndex);
            });
        }

        tocJumpButtons.forEach((btn) => {
            const target = Number(btn.dataset.bookGoto);
            btn.classList.toggle('is-current', target >= firstPageNum && target <= lastPageNum);
        });

        updateBookmarkUi();
    };

    const goToIndex = (targetIdx) => {
        const nextIdx = normalizeIndex(targetIdx);
        if (nextIdx === currentIndex || isFlipping) {
            return;
        }
        const direction = nextIdx > currentIndex ? 'forward' : 'backward';
        isFlipping = true;
        triggerFlipAnimation(direction);
        window.setTimeout(() => {
            currentIndex = nextIdx;
            render(direction);
            isFlipping = false;
        }, isSpread && !reducedMotion.matches ? 160 : 0);

        // Close TOC dropdown after selecting a chapter.
        if (tocPopover && !tocPopover.hidden) {
            tocPopover.hidden = true;
            tocToggle?.setAttribute('aria-expanded', 'false');
        }

        // Persist last read position for convenience.
        writeJson(STORE_KEY_LAST, {
            id: bookId,
            title: bookTitle,
            url: bookUrl,
            page: nextIdx + 1,
            total: totalPages,
            updatedAt: Date.now(),
        });
    };

    const step = (delta) => {
        const increment = isSpread ? 2 : 1;
        goToIndex(currentIndex + delta * increment);
    };

    prevButtons.forEach((btn) => btn.addEventListener('click', () => step(-1)));
    nextButtons.forEach((btn) => btn.addEventListener('click', () => step(1)));

    tocJumpButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const pageNum = Number(btn.dataset.bookGoto) || 1;
            goToIndex(pageNum - 1);
        });
    });

    if (tocToggle && tocPopover) {
        tocToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = tocPopover.hidden;
            tocPopover.hidden = !open;
            tocToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', (event) => {
            if (!tocPopover.hidden && !tocPopover.contains(event.target) && event.target !== tocToggle) {
                tocPopover.hidden = true;
                tocToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    bookmarkButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const saved = getSavedBookmark();
            const visibleStart = currentIndex + 1;
            const visibleEnd = isSpread ? Math.min(currentIndex + 2, totalPages) : visibleStart;
            if (saved !== null && saved >= visibleStart && saved <= visibleEnd) {
                try {
                    localStorage.removeItem(STORE_KEY_BOOKMARK);
                } catch {
                    // ignore
                }
            } else {
                writeJson(STORE_KEY_BOOKMARK, { page: visibleStart, updatedAt: Date.now() });
                writeJson(STORE_KEY_LAST, {
                    id: bookId,
                    title: bookTitle,
                    url: bookUrl,
                    page: visibleStart,
                    total: totalPages,
                    updatedAt: Date.now(),
                });
            }
            updateBookmarkUi();
        });
    });

    themeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            prefs.theme = btn.dataset.bookTheme || 'paper';
            applyPrefs();
        });
    });

    fontButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const delta = btn.dataset.bookFont === 'up' ? 0.08 : -0.08;
            prefs.fontScale = Math.round(Math.min(1.24, Math.max(0.86, prefs.fontScale + delta)) * 100) / 100;
            applyPrefs();
        });
    });

    if (focusButton) {
        focusButton.addEventListener('click', () => {
            const active = stage.classList.toggle('is-focus');
            focusButton.classList.toggle('is-active', active);
            focusButton.setAttribute('aria-pressed', active ? 'true' : 'false');
            document.body.style.overflow = active ? 'hidden' : '';
            const label = focusButton.querySelector('[data-focus-label]');
            if (label) {
                label.textContent = active ? 'Quitter' : 'Focus';
            }
        });
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', (event) => {
        const tag = (event.target.tagName || '').toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || event.target.isContentEditable) {
            return;
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            step(1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            step(-1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            goToIndex(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            goToIndex(totalPages - 1);
        } else if (event.key === 'Escape' && stage.classList.contains('is-focus')) {
            focusButton?.click();
        }
    });

    // Touch swipe navigation on mobile/tablet
    let touchStartX = null;
    let touchStartY = null;
    spread.addEventListener('touchstart', (event) => {
        if (event.touches.length === 1) {
            touchStartX = event.touches[0].clientX;
            touchStartY = event.touches[0].clientY;
        }
    }, { passive: true });

    spread.addEventListener('touchend', (event) => {
        if (touchStartX === null || touchStartY === null || event.changedTouches.length !== 1) {
            return;
        }
        const dx = event.changedTouches[0].clientX - touchStartX;
        const dy = event.changedTouches[0].clientY - touchStartY;
        touchStartX = null;
        touchStartY = null;
        if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.4) {
            step(dx < 0 ? 1 : -1);
        }
    }, { passive: true });

    // Handle viewport crossing between 1-page & 2-page spread
    const onBreakpoint = (event) => {
        isSpread = event.matches;
        buildDots();
        render();
    };
    if (spreadMedia.addEventListener) {
        spreadMedia.addEventListener('change', onBreakpoint);
    }

    // Resume bookmark banner if reader had bookmarked a later page
    const savedPage = getSavedBookmark();
    if (resumeBanner && savedPage && savedPage > 2) {
        if (resumeText) {
            resumeText.textContent = `Vous aviez placé un marque-page à la page ${savedPage} sur ${totalPages}.`;
        }
        resumeBanner.hidden = false;
        resumeGo?.addEventListener('click', () => {
            goToIndex(savedPage - 1);
            resumeBanner.hidden = true;
        });
        resumeDismiss?.addEventListener('click', () => {
            resumeBanner.hidden = true;
        });
    }

    // Optional URL hash / query param ?p=3
    const urlParams = new URLSearchParams(window.location.search);
    const paramPage = Number(urlParams.get('p'));
    if (Number.isInteger(paramPage) && paramPage >= 1 && paramPage <= totalPages) {
        currentIndex = paramPage - 1;
    }

    applyPrefs();
    buildDots();
    render();
})();

// Show "Continuer la lecture" banner on homepage when a reader has progress saved.
(() => {
    const slot = document.querySelector('[data-continue-reading]');
    if (!slot) {
        return;
    }
    try {
        const raw = localStorage.getItem('lisiere_last_book');
        if (!raw) {
            return;
        }
        const data = JSON.parse(raw);
        if (!data || !data.url || !data.title || !data.page || !data.total || data.page <= 1) {
            return;
        }
        const link = slot.querySelector('[data-continue-link]');
        const title = slot.querySelector('[data-continue-title]');
        const meta = slot.querySelector('[data-continue-meta]');
        if (title) { title.textContent = data.title; }
        if (meta) { meta.textContent = `Reprendre à la page ${data.page} sur ${data.total}`; }
        if (link) { link.href = `${data.url}?p=${encodeURIComponent(String(data.page))}`; }
        slot.hidden = false;
    } catch {
        // ignore storage errors
    }
})();
