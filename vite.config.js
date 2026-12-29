import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs'
import { resolve } from 'node:path'
import { createHash } from 'node:crypto'

const ingameScripts = [
    'resources/js/ingame/jquery-1.12.4.min.js',
    'resources/js/ingame/vendor/jquery-ui-1.12.1.js',
    'resources/js/ingame/vendor/anythingslider-1.9.7.js',
    'resources/js/ingame/vendor/jquery.ba-bbq-1.4pre.js',
    'resources/js/ingame/vendor/jquery.colorpicker.js',
    'resources/js/ingame/jquery.js',
    'resources/js/ingame/inventory.js',
    'resources/js/ingame/jquery-spinners.js',
    'resources/js/ingame/messages.js',
    'resources/js/ingame/tooltips.js',
    'resources/js/ingame/trader.js',
    'resources/js/ingame/timerhandler.js',
    'resources/js/ingame/e7c74974620fa35b197315ebdbb8c2.js',
    'resources/js/ingame/region-map.js',
    'resources/js/ingame/messages-pagination.js',
    'node_modules/pusher-js/dist/web/pusher.min.js',
    'node_modules/laravel-echo/dist/echo.iife.js',
    'resources/js/ingame/echo.js',
    'resources/js/ingame/chat.js',
]

/**
 * Concatenates legacy (non-ESM) JS files and integrates them with the Vite manifest.
 *
 * These scripts use jQuery globals and cannot be loaded as ES modules, so they are
 * concatenated as plain text rather than bundled by Rollup.
 *
 * - Dev mode:  a middleware serves the concatenated content at the source path so
 *              @vite() resolves correctly against the dev server.
 * - Build mode: files are written to the output dir and entries are injected into
 *               manifest.json so @vite() resolves correctly from the manifest.
 */
function concatLegacyBundles(bundles, outDir = 'public/build') {
    let command

    return {
        name: 'concat-legacy-bundles',

        configResolved(config) {
            command = config.command
        },

        configureServer(server) {
            for (const { src, files } of bundles) {
                server.middlewares.use((req, res, next) => {
                    if ((req.url ?? '').split('?')[0] === `/${src}`) {
                        const content = files
                            .map(f => readFileSync(resolve(f), 'utf-8'))
                            .join(';\n')
                        res.setHeader('Content-Type', 'application/javascript')
                        res.end(content)
                    } else {
                        next()
                    }
                })
            }
        },

        closeBundle: {
            order: 'post',
            handler() {
                if (command !== 'build') return

                const manifestPath = resolve(outDir, 'manifest.json')
                let manifest = {}
                try {
                    manifest = JSON.parse(readFileSync(manifestPath, 'utf-8'))
                } catch {
                    // manifest may not exist on first run
                }

                mkdirSync(resolve(outDir, 'assets'), { recursive: true })

                for (const { src, files, name } of bundles) {
                    const content = files
                        .map(f => readFileSync(resolve(f), 'utf-8'))
                        .join(';\n')

                    const hash = createHash('sha256')
                        .update(content)
                        .digest('hex')
                        .slice(0, 8)

                    const fileName = `assets/${name}-${hash}.js`
                    writeFileSync(resolve(outDir, fileName), content)
                    manifest[src] = { file: fileName, src, isEntry: true }
                }

                writeFileSync(manifestPath, JSON.stringify(manifest, null, 2))
            },
        },
    }
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/stratcom.css',
                'resources/css/old-pages.css',
                'resources/css/outgame.css',
                'resources/js/stratcom/main.js',
            ],
            refresh: [
                'resources/js/**',
                'resources/views/**',
            ],
        }),
        concatLegacyBundles([
            { src: 'resources/js/ingame.js', files: ingameScripts, name: 'ingame' },
        ]),
    ],
})
