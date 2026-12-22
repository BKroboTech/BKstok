"""Catalog integrity checks shared by local runs and CI."""
import json
import re
from collections import Counter
from pathlib import Path


def unique(pairs):
    result = dict(pairs)
    assert len(result) == len(pairs), 'Duplicate translation key'
    return result


def placeholders(text):
    return Counter(re.findall(r'\{\{?\w+\}\}?|(?<!\w):[a-zA-Z_]\w*|%(?:\d+\$)?[sd]', text))


def catalog(code):
    return json.loads(Path(f'lang/{code}.json').read_text(encoding='utf8'), object_pairs_hook=unique)


source = catalog('tr')
for code in ('tr', 'en', 'de'):
    messages = catalog(code)
    assert messages.keys() == source.keys(), (code, messages.keys() ^ source.keys())
    for key, value in messages.items():
        assert isinstance(value, str) and value.strip(), (code, key)
        assert placeholders(value) == placeholders(source[key]), (code, key)

for path in Path('resources/js').glob('*'):
    if path.suffix not in ('.vue', '.ts'):
        continue
    for key in re.findall(r"""\b(?:tr|t)\(['"]([^'"\n]+)['"]\)""", path.read_text(encoding='utf8')):
        assert key in source, (path, key)
print(f'{len(source)} messages checked in three languages')
