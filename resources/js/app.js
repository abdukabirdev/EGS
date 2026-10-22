document.addEventListener('alpine:init', () => {
    /**
     * Pins a section while the page scrolls through its steps.
     * Each step stays active for an equal share of the section's extra scroll height,
     * so scrolling down (or back up) switches the steps first and only then moves the page on.
     */
    window.Alpine.data('scrollSteps', (count) => ({
        active: 0,
        count,

        init() {
            this.update();
        },

        scrollRange() {
            return this.$el.offsetHeight - window.innerHeight;
        },

        update() {
            const range = this.scrollRange();

            if (range <= 0) {
                return;
            }

            const progress = Math.min(Math.max(-this.$el.getBoundingClientRect().top / range, 0), 0.9999);

            this.active = Math.floor(progress * this.count);
        },

        go(index) {
            const sectionTop = window.scrollY + this.$el.getBoundingClientRect().top;
            const stepHeight = this.scrollRange() / this.count;

            window.scrollTo({ top: sectionTop + (index + 0.5) * stepHeight, behavior: 'smooth' });
        },
    }));
});
