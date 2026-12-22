// Alpine comes with Livewire. Register components before it starts.
document.addEventListener('alpine:init', () => {
    /**
     * The 3D board on /bouw-je-board. Three.js is big, so board3d.js is loaded with import()
     * only when this component starts: Vite splits it into its own file, and other pages
     * never download it.
     *
     * Livewire sends the chosen parts as a "board-changed" event; this passes them to board.set().
     */
    window.Alpine.data('boardStage', (initial) => ({
        board: null,
        failed: false,
        apart: false,
        camera: 'schuin',

        async init() {
            try {
                const { Board3D } = await import('./board3d.js');
                this.board = new Board3D(this.$refs.canvas);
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
            this.board?.dispose();
        },

        update(config) {
            if (this.board && config) {
                this.board.set(config);
            }
        },

        view(name) {
            this.camera = name;
            this.board?.view(name);
        },

        toggleApart() {
            this.apart = ! this.apart;

            // Close-ups don't work with the parts spread out.
            if (['truck', 'wiel', 'bout'].includes(this.camera)) {
                this.view('schuin');
            }

            this.board?.explode(this.apart);
        },

        zoom(factor) {
            this.board?.zoom(factor);
        },
    }));
});
