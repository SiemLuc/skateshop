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

            async init() {
                try {
                    const { Board3D } = await import('./board3d.js');
                    board = new Board3D(this.$refs.canvas);
                } catch (error) {
                    // No WebGL (or the import failed): show the drawing instead. Choosing still works.
                    console.warn(error);
                    this.failed = true;

                    return;
                }

                this.update(initial);
                this.view(this.camera);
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
        };
    });
});
