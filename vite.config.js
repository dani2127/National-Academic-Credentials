import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Shared by every page (<x-head>)
                'resources/css/app.css',
                'resources/js/app.js',
                // Signed-in app shell (layouts/nacvs.blade.php)
                'resources/css/layouts/app-shell.css',
                // Only on pages with charts
                'resources/js/charts.js',
                // Standalone public / auth pages
                'resources/css/pages/welcome.css',
                'resources/css/pages/auth.css',
                'resources/css/pages/register.css',
                'resources/css/pages/verify.css',
                'resources/css/pages/result.css',
            ],
            refresh: true,
        }),
    ],
});
