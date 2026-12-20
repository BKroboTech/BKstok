"""Reproduce the checkout ref collision and rehearse a future tag without publishing."""
import hashlib
from pathlib import Path
import subprocess
import sys
from tempfile import TemporaryDirectory
import zipfile

script = Path('.github/release.py').resolve()
workflow = Path('.github/workflows/release.yml').read_text()
assert 'ref: ${{ github.sha }}' in workflow
assert 'fetch-depth: 0' in workflow
assert 'python3 .github/release.py "$GITHUB_REF_NAME" --verify-refs' in workflow
tag = 'v9.8.7'
ref = 'refs/tags/' + tag


def git(repo, *args):
    return subprocess.check_output(['git', *args], cwd=repo, text=True).strip()


def package(repo, failure=None):
    result = subprocess.run([sys.executable, str(script), tag, '--verify-refs'],
                            cwd=repo, capture_output=True, text=True)
    if failure:
        assert result.returncode and failure in result.stderr, result.stderr
        assert not (repo / '.tools/release').exists()
        print('Rejected:', failure)
    else:
        assert result.returncode == 0, result.stderr
        print(result.stdout.strip())


with TemporaryDirectory() as tmp:
    source = Path(tmp) / 'source'
    source.mkdir()
    git(source, 'init', '-q', '-b', 'main')
    git(source, 'config', 'user.name', 'Fixture')
    git(source, 'config', 'user.email', 'fixture@example.com')
    git(source, 'commit', '-qm', 'initial', '--allow-empty')
    old = git(source, 'rev-parse', 'HEAD')
    (source / 'VERSION').write_text('9.8.7\n')
    (source / 'CHANGELOG.md').write_text(
        '## [9.8.7] - 2030-01-01\n\nFixture notes\n\n## [9.8.6] - 2029-12-31\nOld notes\n')
    git(source, 'add', 'VERSION', 'CHANGELOG.md')
    git(source, 'commit', '-qm', 'fixture release')
    git(source, 'tag', '-a', tag, '-m', 'fixture')
    sha = git(source, 'rev-parse', 'HEAD')
    for case in ('original', 'wrong-tag', 'wrong-main', 'valid'):
        runner = Path(tmp) / case
        runner.mkdir()
        git(runner, 'init', '-q')
        git(runner, 'remote', 'add', 'origin', source.as_posix())
        git(runner, 'fetch', '-q', 'origin', '+refs/heads/*:refs/remotes/origin/*',
            '+refs/tags/*:refs/tags/*')
        assert git(runner, 'cat-file', '-t', ref) == 'tag'
        if case == 'original':
            # Only in this disposable runner, replay the second fetch seen in Actions.
            git(runner, 'fetch', '-q', '--no-tags', 'origin', '+' + sha + ':' + ref)
            assert git(runner, 'cat-file', '-t', ref) == 'commit'
        git(runner, 'checkout', '-q', '--detach', sha)
        if case == 'original':
            package(runner, 'must be an annotated tag')
        elif case == 'wrong-tag':
            git(runner, '-c', 'user.name=Fixture', '-c', 'user.email=fixture@example.com',
                'tag', '-fa', tag, old, '-m', 'wrong target')
            package(runner, 'does not point to HEAD')
        elif case == 'wrong-main':
            git(runner, 'update-ref', 'refs/remotes/origin/main', old)
            package(runner, 'HEAD must match origin/main')
        else:
            package(runner)
            out = runner / '.tools/release'
            archive = out / f'BKstok-{tag}.zip'
            assert (out / 'notes.md').read_text() == 'Fixture notes\n'
            digest = hashlib.sha256(archive.read_bytes()).hexdigest()
            assert archive.with_suffix('.zip.sha256').read_text() == f'{digest}  {archive.name}\n'
            with zipfile.ZipFile(archive) as package_zip:
                assert package_zip.comment.decode() == sha
                assert package_zip.read(archive.stem + '/VERSION').strip() == b'9.8.7'
