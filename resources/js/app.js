// Alpine comes with Livewire. Register components before it starts.
document.addEventListener('alpine:init', () => {
    /**
     * The 3D board on /bouw-je-board. Three.js is big, so board3d.js is loaded with import()
     * only when this component starts: Vite splits it into its own file, and other pages
     * never download it.
     *
     * Livewire sends the chosen parts as a "board-changed" event; this passes them to board.set().
     */
    window.Alpine.data('boardStage', (initial) => {
        // Not in the returned object on purpose: Alpine makes everything there reactive by
        // wrapping it in a Proxy. A Three.js scene behind a Proxy renders very slowly or not at all.
        let board = null;

        return {
            failed: false,
            apart: false,
            camera: 'schuin',
            // The sticker waiting for a click on the board (its key), and the stickers on it.
            armed: null,
            placed: [],

            async init() {
                try {
                    const { Board3D } = await import('./board3d.js');
                    board = new Board3D(this.$refs.canvas);
                    board.onStickers = (list) => {
                        this.placed = list;
                        this.armed = null;
                    };
                } catch (error) {
                    // No WebGL (or the import failed): show the drawing instead. Choosing still works.
                    console.warn(error);
                    this.failed = true;

                    return;
                }

                this.update(initial);
                this.view(this.camera);
            },

            /** Pick a sticker; the next click on the board puts it there. Again: put it back. */
            arm(sticker) {
                this.armed = this.armed === sticker.key ? null : sticker.key;
                board?.arm(this.armed ? { name: sticker.name, url: sticker.url, width: sticker.width } : null);
            },

            /** Turn a sticker on the board by deg degrees. */
            turnSticker(id, deg) {
                board?.turnSticker(id, deg);
            },

            /** Take one sticker off (its id), or all of them ('all'). */

            unstick(id) {
                board?.unstick(id);
            },

            destroy() {

                board?.dispose();
                board = null;
            },

            update(config) {
                if (board && config) {
                    // Livewire hands over a reactive copy; give Three.js plain data.
                    board.set(JSON.parse(JSON.stringify(config)));
                }
            },

            view(name) {
                this.camera = name;
                board?.view(name);
            },

            toggleApart() {
                this.apart = ! this.apart;

                // Close-ups don't work with the parts spread out.
                if (['truck', 'wiel', 'bout'].includes(this.camera)) {
                    this.view('schuin');
                }

                board?.explode(this.apart);
            },

            zoom(factor) {
                board?.zoom(factor);
            },

            kickflip() {
                board?.kickflip();
            },

        };
    });

    /**
     * A row of products that scrolls sideways: arrow buttons move it a few cards, a mouse can drag
     * it (touch already swipes) and the arrows switch off at either end.
     */
    window.Alpine.data('rail', () => {
        let drag = null;
        let watcher = null;

        return {
            atStart: true,
            atEnd: true,

            init() {
                this.edges();
                // Livewire swaps the cards when the category changes; the ends have to follow.
                watcher = new MutationObserver(() => this.edges());
                watcher.observe(this.$refs.track, { childList: true });
                window.addEventListener('resize', () => this.edges());
            },

            destroy() {
                watcher?.disconnect();
            },

            edges() {
                const t = this.$refs.track;
                this.atStart = t.scrollLeft <= 2;
                this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 2;
            },

            go(direction) {
                const t = this.$refs.track;
                t.scrollBy({ left: direction * t.clientWidth * 0.8, behavior: 'smooth' });
            },

            grab(e) {
                if (e.pointerType !== 'mouse' || e.button !== 0) return;
                drag = { x: e.clientX, left: this.$refs.track.scrollLeft, moved: false };
            },

            pull(e) {
                if (!drag) return;
                const dx = e.clientX - drag.x;
                if (!drag.moved && Math.abs(dx) < 6) return;
                drag.moved = true;
                // Snapping fights the drag, so it is off until the mouse lets go.
                this.$refs.track.style.scrollSnapType = 'none';
                this.$refs.track.scrollLeft = drag.left - dx;
            },

            drop() {
                if (!drag) return;
                const moved = drag.moved;
                drag = null;
                this.$refs.track.style.scrollSnapType = '';
                // A drag that ends on a card is not a click on it.
                if (moved) window.addEventListener('click', (e) => e.preventDefault(), { capture: true, once: true });
            },
        };
    });

    /**
     * The map in "Parken en spots". Leaflet is loaded with import() only here. The section keeps
     * which spot is picked (spot); a click on a pin sends "spot-picked" up to change it.
     */
    window.Alpine.data('spotMap', (spots) => {
        let pick = null;

        return {
            failed: false,

            async init() {
                try {
                    const { spotMap } = await import('./spot-map.js');
                    pick = spotMap(this.$refs.map, spots, (i) => this.$dispatch('spot-picked', i));
                    pick(this.spot);
                } catch (error) {
                    console.warn(error);
                    this.failed = true;
                }
            },

            show(i) {
                pick?.(i);
            },
        };
    });
});
