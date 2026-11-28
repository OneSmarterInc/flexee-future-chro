import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';

// The site is Blade and Livewire (decision B8). Vite builds one stylesheet;
// Livewire brings its own script, Alpine included.
export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css'],
            refresh: true,
        }),
        tailwindcss(),
    ]),
    server: {
        watch: {
            ignored: ['**/.claude/**', '**/vendor/**'],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'design/**',
            'economics/**',
            'node_modules/**',
            'public/**',
        ],
        options: {
            denyWarnings: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        ignorePatterns: [
            '.github/**',
            'design/**',
            'economics/**',
            '*.md',
            'composer.json',
            'resources/views/**',
        ],
        sortTailwindcss: {
            entryPoint: 'resources/css/app.css',
        },
    },
});
