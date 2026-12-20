"""Check every reachable commit, including merge trees."""
import hashlib
import re
import subprocess


def git(*args):
    return subprocess.check_output(['git', *args]).decode('utf8', 'replace')


def check(ok, category):
    if not ok:
        raise SystemExit(f'{commit[:10]} failed {category}')


reader = subprocess.Popen(['git', 'cat-file', '--batch'], stdin=subprocess.PIPE, stdout=subprocess.PIPE)


def blob(oid):
    reader.stdin.write((oid + '\n').encode())
    reader.stdin.flush()
    size = int(reader.stdout.readline().split()[2])
    data = reader.stdout.read(size)
    reader.stdout.read(1)
    return data.decode('utf8', 'replace')


seen = set()
legacy = set(git('rev-list', '559f88488631c3fd2b775c9f416221b738a3b9e4', '173ea1c98f26c57008f3654fe67b082fced31be9').split())
# Reviewed documentation commit predating removal of the old contact links.
legacy.add('80ba7b3d73b2b029881bdee90f19ff8533fbf03c')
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
        data = blob(meta.split()[-1])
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
            check(allowed and hashlib.sha256(address.encode()).hexdigest() == 'dbe7c1a6a730b37b6eb2df392cfbba6ffa3622befd1b7197c19748fd63ff2bd1', 'address in ' + path)
reader.stdin.close()
reader.wait()
print(f'Checked {len(seen)} file revisions')
