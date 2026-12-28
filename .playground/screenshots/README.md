# Directory screenshots

Real captures of the plugin running in the Playground demo store, framed for WordPress.org.

1. Boot the demo store: `npx @wp-playground/cli@latest server --blueprint=../blueprint.json --port=9400`
2. In a scratch folder: `npm install puppeteer-core`, copy `capture.mjs` there, run `node capture.mjs` (or `node capture.mjs 3 7` for single shots). It drives the installed Microsoft Edge and writes `raw/raw-*.png`.
3. Put `frame.html` next to `raw/` and render each slide at 1280×960 with headless Edge: `frame.html?i=0` … `?i=9` → `.wordpress-org/screenshot-1.png` … `-10.png`. The frame loads Atkinson Hyperlegible from the cartessia-site repo's node_modules.
4. Keep the readme's `== Screenshots ==` captions in step with the slide titles in `frame.html`.
