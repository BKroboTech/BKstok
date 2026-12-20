"""Check every reachable commit, including merge trees."""
import re
import subprocess


def git(*args):
    return subprocess.check_output(['git', *args]).decode('utf8', 'replace')


def check(ok, category):
    if not ok:
        raise SystemExit(f'{commit[:10]} failed {category}')


seen = set()
legacy = set(git('rev-list', '559f884', '56e7bc3').split())
email = re.compile(r'[\w.+-]+@[\w.-]+\.[a-zA-Z]{2,}')
private_path = re.compile(r'(?i)(?:[a-z]:[\\/](?:users|projects|ai_works)[\\/]|/(?:Users|home)/[\w.-]+/)')
blocked = re.compile(r'(?i)(^|/)(local|private-local|config\.php|\.env(?:\..*)?|.*\.(?:sql|sqlite3?|bak|key|pem|dump|bksafe))($|/)')
for commit in git('rev-list', '--all').split():
    author, committer, message = git('show', '-s', '--format=%ae%n%ce%n%B', commit).split('\n', 2)
    for address in (author, committer):
        check(address.endswith('@users.noreply.github.com'), 'identity')
    check(not private_path.search(message), 'message path')
    for address in email.findall(message):
        check(address.endswith('@users.noreply.github.com') or
              (commit in legacy and address.endswith('@anthropic.com')), 'message address')
    for entry in git('ls-tree', '-rz', commit).split('\0')[:-1]:
        meta, path = entry.split('\t', 1)
        check(path == '.env.example' or not blocked.search(path), 'tracked path')
        key = (meta, path, commit in legacy)
        if key in seen:
            continue
        seen.add(key)
        data = git('cat-file', 'blob', meta.split()[-1])
        if '\0' in data:
            continue
        check(not private_path.search(data), 'local path in ' + path)
        if path in ('composer.lock', 'package-lock.json'):
            continue
        for address in email.findall(data):
            if address.endswith(('@example.com', '@example.invalid', '@ornek.com')):
                continue
            allowed = path in ('README.md', 'SECURITY.md') or (
                commit in legacy and path in ('resources/js/About.vue', 'tests/browser/languages.spec.ts'))
            check(allowed and address == 'info@' + 'bahadirkondur' + '.com', 'address in ' + path)
print(f'Checked {len(seen)} file revisions')
