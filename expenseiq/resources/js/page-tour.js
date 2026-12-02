// Guided tour of one page.
//
// Steps come from config/tours.php. Each step points at an element marked data-tour="...".
// The tour starts by itself the first time the user opens the page (remembered on the server),
// and again whenever the "?" button in the page header dispatches the "start-tour" event.

document.addEventListener('alpine:init', () => {
    window.Alpine.data('pageTour', (config) => {
        // Kept out of Alpine's reactive state on purpose.
        let seen = config.seen;
        let target = null;
        let animateTimer = null;

        return {
            steps: [],
            index: 0,
            active: false,
            animate: false, // smooth movement between steps, but not while the page is scrolling
            spot: { top: 0, left: 0, width: 0, height: 0 },
            pop: { top: -9999, left: -9999 },

            init() {
                window.addEventListener('resize', () => this.reposition());
                window.addEventListener('scroll', () => this.reposition(), true);

                if (!seen) {
                    // Let the page (and its Livewire parts) finish rendering first.
                    setTimeout(() => this.start(), 700);
                }
            },

            // ------------------------------------------------------------ state for the template

            get step() {
                return this.steps[this.index] || { title: '', body: '' };
            },

            get isLast() {
                return this.index >= this.steps.length - 1;
            },

            get spotStyle() {
                const s = this.spot;

                return `top:${s.top}px;left:${s.left}px;width:${s.width}px;height:${s.height}px;box-shadow:0 0 0 9999px rgba(0,0,0,.55);`;
            },

            get popStyle() {
                return `top:${this.pop.top}px;left:${this.pop.left}px;`;
            },

            // ------------------------------------------------------------ running the tour

            find(step) {
                const el = step ? document.querySelector(`[data-tour="${step.target}"]`) : null;

                // getClientRects() is empty for hidden elements (and still works for fixed ones)
                return el && el.getClientRects().length ? el : null;
            },

            start() {
                // Only keep the steps whose element is on the page right now.
                this.steps = config.steps.filter((step) => this.find(step));

                if (!this.steps.length) return;

                this.active = true;
                this.show(0, 1);
            },

            show(i, direction) {
                const el = this.find(this.steps[i]);

                if (!el) {
                    // The element went away: skip it.
                    const next = i + direction;

                    return next >= 0 && next < this.steps.length ? this.show(next, direction) : this.finish();
                }

                this.index = i;
                target = el;

                this.animate = true;
                clearTimeout(animateTimer);
                animateTimer = setTimeout(() => (this.animate = false), 350);

                // Bring it into view. Very tall elements are lined up with the top instead of the middle.
                const tall = el.getBoundingClientRect().height > window.innerHeight * 0.7;
                el.scrollIntoView({ block: tall ? 'start' : 'center', behavior: 'auto' });
                if (tall) window.scrollBy(0, -24);

                this.reposition();

                this.$nextTick(() => {
                    if (this.$refs.next) this.$refs.next.focus({ preventScroll: true });
                });
            },

            next() {
                this.isLast ? this.finish() : this.show(this.index + 1, 1);
            },

            prev() {
                if (this.index > 0) this.show(this.index - 1, -1);
            },

            finish() {
                this.active = false;
                target = null;

                if (!seen) {
                    seen = true;
                    this.markSeen();
                }
            },

            markSeen() {
                fetch(config.markUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': config.csrf, Accept: 'application/json' },
                }).catch(() => {});
            },

            onKey(e) {
                if (!this.active) return;

                if (e.key === 'Escape') {
                    e.preventDefault();
                    this.finish();
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    this.next();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    this.prev();
                }
            },

            // ------------------------------------------------------------ positions

            reposition() {
                if (!this.active || !target) return;

                const pad = 8;
                const r = target.getBoundingClientRect();

                this.spot = {
                    top: r.top - pad,
                    left: r.left - pad,
                    width: r.width + pad * 2,
                    height: r.height + pad * 2,
                };

                // Wait until the new text is drawn so the popover can be measured.
                this.$nextTick(() => {
                    this.pop = this.place();
                });
            },

            // Below the element if it fits, else above, else beside it, else floating at the bottom.
            place() {
                const pop = this.$refs.popover;
                const pw = pop.offsetWidth;
                const ph = pop.offsetHeight;
                const s = this.spot;
                const vw = window.innerWidth;
                const vh = window.innerHeight;
                const gap = 14;
                const m = 16;

                const clamp = (v, min, max) => Math.max(min, Math.min(v, max));
                const x = clamp(s.left + s.width / 2 - pw / 2, m, vw - pw - m);
                const y = clamp(s.top + s.height / 2 - ph / 2, m, vh - ph - m);

                if (s.top + s.height + gap + ph <= vh - m) return { top: s.top + s.height + gap, left: x };
                if (s.top - gap - ph >= m) return { top: s.top - gap - ph, left: x };
                if (s.left + s.width + gap + pw <= vw - m) return { top: y, left: s.left + s.width + gap };
                if (s.left - gap - pw >= m) return { top: y, left: s.left - gap - pw };

                return { top: vh - ph - m, left: x };
            },
        };
    });
});