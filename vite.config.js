import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/sanitize.css',
                'resources/css/common.css',
                'resources/css/auth/verify-email.css',
                'resources/css/user/register.css',
                'resources/css/user/login.css',
                'resources/css/user/stamp.css',
                'resources/css/user/attendance-list.css',
                'resources/css/user/attendance-detail.css',
                'resources/css/user/correction-request-list.css',
                'resources/css/admin/login.css',
                'resources/css/admin/attendance-list.css',
                'resources/css/admin/attendance-detail.css',
                'resources/css/admin/correction-request-list.css',
                'resources/css/admin/correction-request-approval.css',
                'resources/css/admin/staff-list.css',
                'resources/css/admin/staff-attendance-list.css',
            ],
            refresh: true,
        }),
    ],
});