import hashlib
import json
import subprocess
import sys
import zipfile
from pathlib import Path

sys.path.insert(0, '.github')
sys.dont_write_bytecode = True
from release import notes

version = Path('VERSION').read_text().strip()
tag = 'v' + version
try:
    notes(tag + '.1')
except ValueError:
    pass
else:
    raise AssertionError('Accepted wrong tag')
assert 'version' not in json.loads(Path('package.json').read_text())
assert 'version' not in json.loads(Path('package-lock.json').read_text())['packages']['']
subprocess.run([sys.executable, '.github/release.py', tag], check=True)
out = Path('.tools/release')
archive = out / f'BKstok-{tag}.zip'
assert archive.with_suffix('.zip.sha256').read_text().split()[0] == hashlib.sha256(archive.read_bytes()).hexdigest()
with zipfile.ZipFile(archive) as package:
    assert package.testzip() is None
    assert package.read(archive.stem + '/VERSION').decode().strip() == version
    assert archive.stem + '/.env' not in package.namelist()
    root = archive.stem + '/'
    assert root + 'public/index.php' in package.namelist()
    wrapper = root + 'deploy/public_html/index.php'
    assert [n for n in package.namelist() if n.startswith(root + 'deploy/public_html/')
            and not n.endswith('/')] == [wrapper]
    assert package.read(wrapper).decode().splitlines() == [
        '<?php', "require __DIR__.'/../public/index.php';"
    ]
body = (out / 'notes.md').read_text(encoding='utf8')
assert body.strip() and '\n## ' not in body
