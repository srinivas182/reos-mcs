"""Checks the code-scanning rules still catch what they should (S23.17).

Every line after a "ruleid: <id>" comment in .semgrep/fixtures must be found by
that rule, and nothing else may be found. Run: semgrep scan --config
.semgrep/reos.yml --json --x-ignore-semgrepignore-files .semgrep/fixtures | python3 -I .semgrep/check-fixtures.py
"""

import json
import pathlib
import re
import sys

found = {(pathlib.Path(r["path"]).name, r["start"]["line"], r["check_id"].split(".")[-1]) for r in json.load(sys.stdin)["results"]}
expected = set()

for fixture in pathlib.Path(".semgrep/fixtures").iterdir():
    lines = fixture.read_text().splitlines()
    for number, line in enumerate(lines, start=1):
        match = re.search(r"ruleid: (reos\.[\w.-]+)", line)
        if match:
            expected.add((fixture.name, number + 1, match.group(1).split(".")[-1]))

missed, extra = sorted(expected - found), sorted(found - expected)
for item in missed:
    print(f"::error::Rule {item[2]} no longer catches {item[0]} line {item[1]}")
for item in extra:
    print(f"::error::Rule {item[2]} wrongly flags {item[0]} line {item[1]}")
print(f"{len(expected)} fixtures, {len(missed)} missed, {len(extra)} wrongly flagged")
sys.exit(1 if missed or extra else 0)
