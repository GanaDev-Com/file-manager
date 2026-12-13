import { defineConfig } from 'vite';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname);

export default defineConfig({
    root,
    base: './',
    build: {
        outDir: 'dist',
        emptyOutDir: true,
        manifest: false,
        rollupOptions: {
            input: {
                'file-manager': resolve(root, 'resources/js/file-manager.js'),
                'vendor': resolve(root, 'resources/js/vendor.js'),
                'picker': resolve(root, 'resources/js/picker.js'),
            },
            output: {
                entryFileNames: '[name].js',
                chunkFileNames: 'chunks/[name]-[hash].js',
                assetFileNames: (assetInfo) => {
                    const name = assetInfo.names?.[0] ?? assetInfo.name ?? '';

                    if (name.endsWith('.css')) {
                        return 'assets/[name][extname]';
                    }

                    return 'assets/[name]-[hash][extname]';
                },
            },
        },
    },
});
