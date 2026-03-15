import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/template.css',
                'resources/css/template-menu.css',
                'resources/css/template-auth.css',
                'resources/js/template.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        target: 'es2020',
        minify: 'esbuild',
        cssMinify: true,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        return 'vendor';
                    }
                },
            },
        },
        sourcemap: false,
        reportCompressedSize: true,
    },
});
