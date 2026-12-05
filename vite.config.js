import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/home.js',
                'resources/js/customers.js',
                'resources/js/login.js',
                'resources/js/admin.js',
                'resources/js/admin-customers.js',
                'resources/js/admin-supplies.js',
                'resources/js/admin-supply-items.js',
                'resources/js/admin-customer-payments.js',
                'resources/js/admin-customer-analytics.js',
                'resources/js/admin-analytics.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
