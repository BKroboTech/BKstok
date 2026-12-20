"""Build a source archive from the checked-out release commit."""
import hashlib
import re
import subprocess
import sys
from pathlib import Path


def notes(tag):
    version = Path('VERSION').read_text().strip()
    if not re.fullmatch(r'(?:0|[1-9]\d*)(?:\.(?:0|[1-9]\d*)){2}', version) or tag != 'v' + version:
        raise ValueError('Tag and VERSION must match')
    section = re.split(r'^## ', Path('CHANGELOG.md').read_text(encoding='utf8'), flags=re.M)[1]
    heading, body = section.split('\n', 1)
    if not re.fullmatch(r'\[' + re.escape(version) + r'\] - \d{4}-\d{2}-\d{2}', heading) or not body.strip():
        raise ValueError('Missing release notes')
    return body.strip() + '\n'


if __name__ == '__main__':
    tag = sys.argv[1]
    body = notes(tag)
    out = Path('.tools/release')
    out.mkdir(parents=True, exist_ok=True)
    archive = out / f'BKstok-{tag}.zip'
    subprocess.run(['git', 'archive', '--format=zip', f'--prefix={archive.stem}/',
                    '-o', str(archive), 'HEAD'], check=True)
    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    archive.with_suffix('.zip.sha256').write_bytes(f'{digest}  {archive.name}\n'.encode())
    (out / 'notes.md').write_text(body, encoding='utf8')
