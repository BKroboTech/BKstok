"""Build a source archive from the checked-out release commit."""
import argparse
import hashlib
import re
import subprocess
from pathlib import Path


def notes(tag):
    version = Path('VERSION').read_text().strip()
    if not re.fullmatch(r'(?:0|[1-9]\d*)(?:\.(?:0|[1-9]\d*)){2}', version) or tag != 'v' + version:
        raise ValueError('Tag and VERSION must match')
    sections = re.split(r'^## ', Path('CHANGELOG.md').read_text(encoding='utf8'), flags=re.M)[1:]
    if sections and sections[0].startswith('[Yayımlanmadı]'):
        sections.pop(0)
    if not sections:
        raise ValueError('Missing release section')
    section = sections[0]
    heading, body = section.split('\n', 1)
    if not re.fullmatch(r'\[' + re.escape(version) + r'\] - \d{4}-\d{2}-\d{2}', heading) or not body.strip():
        raise ValueError('Missing release notes')
    return body.strip() + '\n'


def verify_refs(tag):
    def git(*args):
        return subprocess.check_output(['git', *args], text=True).strip()

    ref = 'refs/tags/' + tag
    if git('cat-file', '-t', ref) != 'tag':
        raise SystemExit(f'{ref} must be an annotated tag')
    head = git('rev-parse', 'HEAD')
    if git('rev-parse', ref + '^{commit}') != head:
        raise SystemExit(f'{ref} does not point to HEAD')
    if git('rev-parse', 'refs/remotes/origin/main') != head:
        raise SystemExit('HEAD must match origin/main')
    print(f'Validated annotated tag {tag} at main commit {head}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('tag')
    parser.add_argument('--verify-refs', action='store_true')
    args = parser.parse_args()
    tag = args.tag
    body = notes(tag)
    if args.verify_refs:
        verify_refs(tag)
    out = Path('.tools/release')
    out.mkdir(parents=True, exist_ok=True)
    archive = out / f'BKstok-{tag}.zip'
    subprocess.run(['git', 'archive', '--format=zip', f'--prefix={archive.stem}/',
                    '-o', str(archive), 'HEAD'], check=True)
    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    archive.with_suffix('.zip.sha256').write_bytes(f'{digest}  {archive.name}\n'.encode())
    (out / 'notes.md').write_text(body, encoding='utf8')
