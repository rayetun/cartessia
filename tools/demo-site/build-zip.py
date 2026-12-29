"""Package the demo plugin for upload to cartessia.rayetun.com.

    python tools/demo-site/build-zip.py [out.zip]

Writes cartessia-demo.zip with the plugin at the top level and the articles
copied into cartessia-demo/articles/ (Markdown and covers only: the _specs and
_tests evidence folders stay in the repo). Paths use forward slashes, which
WordPress's unzipper needs; Windows' built-in zip writes backslashes.
"""

import os
import sys
import zipfile

HERE = os.path.dirname(os.path.abspath(__file__))
PLUGIN = os.path.join(HERE, 'cartessia-demo')
ARTICLES = os.path.join(HERE, 'articles')
COVER_EXT = ('.webp', '.png', '.jpg')


def main():
    out = sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'cartessia-demo.zip')
    count = 0
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as zf:
        for root, dirs, files in os.walk(PLUGIN):
            dirs[:] = sorted(d for d in dirs if not d.startswith('.'))
            for name in sorted(files):
                if name.startswith('.') or name.startswith('zz-') or name.endswith('-tmp.js'):
                    continue
                full = os.path.join(root, name)
                rel = os.path.relpath(full, HERE).replace(os.sep, '/')
                zf.write(full, rel)
                count += 1
        for name in sorted(os.listdir(ARTICLES)):
            full = os.path.join(ARTICLES, name)
            if not os.path.isfile(full) or name.startswith(('_', '.')):
                continue
            if not (name.endswith('.md') or name.endswith(COVER_EXT)):
                continue
            # A WebP cover makes its PNG source redundant on the site.
            stem, ext = os.path.splitext(name)
            if ext == '.png' and os.path.exists(os.path.join(ARTICLES, stem + '.webp')):
                continue
            zf.write(full, 'cartessia-demo/articles/' + name)
            count += 1
    size = os.path.getsize(out)
    print(f'Wrote {out}: {count} files, {size / 1024:.0f} KB')


if __name__ == '__main__':
    main()
