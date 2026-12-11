import { defineConfig } from 'vite-plus';

export default defineConfig({
    build: {
        outDir: 'public/widget',
        emptyOutDir: true,
        lib: {
            entry: 'widget/src/recomenda.js',
            name: 'RecomendaWidget',
            formats: ['iife'],
            fileName: () => 'recomenda.js',
        },
    },
});
