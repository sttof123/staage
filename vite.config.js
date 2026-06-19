import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        host: '0.0.0.0', 
        hmr: {
            host: 'localhost', 
        },
        // 🔄 MODIFIEZ CETTE LIGNE ICI POUR CORRESPONDRE À VOTRE URL NGROK :
        allowedHosts: ['.ngrok-free.dev', '.ngrok-free.app'] 
    },
});