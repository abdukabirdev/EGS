document.addEventListener('alpine:init', () => {
    /**
     * Switches the steps of a section, e.g. the logistics solutions.
     * When the section's panel (`x-ref="panel"`) is sticky (desktop), the panel stays pinned while the page scrolls,
     * each step stays active for an equal share of the section's extra scroll height, and only then the page moves on.
     * Otherwise (tablet, mobile) the steps are switched by clicking them.
     */
    window.Alpine.data('scrollSteps', (count) => ({
        active: 0,
        count,
        markerOffset: 0,

        init() {
            this.update();
            this.$watch('active', () => this.moveMarker());
        },

        isPinned() {
            return getComputedStyle(this.$refs.panel).position === 'sticky';
        },

        stickyTop() {
            return parseFloat(getComputedStyle(this.$refs.panel).top) || 0;
        },

        scrollRange() {
            return this.$el.offsetHeight - this.$refs.panel.offsetHeight;
        },

        update() {
            this.moveMarker();

            if (! this.isPinned()) {
                return;
            }

            const range = this.scrollRange();

            if (range <= 0) {
                return;
            }

            const progress = Math.min(Math.max((this.stickyTop() - this.$el.getBoundingClientRect().top) / range, 0), 0.9999);

            this.active = Math.floor(progress * this.count);
        },

        /**
         * Moves the white marker on the vertical line next to the active step.
         */
        moveMarker() {
            const first = this.$refs.step0;
            const current = this.$refs[`step${this.active}`];

            this.markerOffset = first && current ? current.offsetTop - first.offsetTop : 0;
        },

        go(index) {
            if (! this.isPinned()) {
                this.active = index;

                return;
            }

            const sectionTop = window.scrollY + this.$el.getBoundingClientRect().top;
            const stepHeight = this.scrollRange() / this.count;

            window.scrollTo({ top: sectionTop - this.stickyTop() + (index + 0.5) * stepHeight, behavior: 'smooth' });
        },
    }));
});
