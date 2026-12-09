#!/usr/bin/env python3
"""Extract gettext strings from PHP sources into a .pot file (no WP-CLI needed).

Usage: python3 tools/i18n/extract.py <source_dir> <text-domain> <output.pot>
Handles __(), _e(), esc_html__(), esc_html_e(), esc_attr__(), esc_attr_e(), _x(), _n(), _n_noop().
For a full-featured alternative use: wp i18n make-pot <dir>.
"""
import os
import re
import sys

FUNCS = r"(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_x|_n|_n_noop)"
STR = r"'((?:[^'\\]|\\.)*)'"
CALL = re.compile(r"\b(" + FUNCS + r")\(\s*" + STR + r"(?:\s*,\s*" + STR + r")?(?:\s*,\s*" + STR + r")?", re.S)


def unescape(s):
    return s.replace("\\'", "'").replace("\\\\", "\\")


def po_escape(s):
    return s.replace("\\", "\\\\").replace('"', '\\"').replace("\n", "\\n")


def extract(src, domain):
    entries = {}
    for root, _, files in os.walk(src):
        for name in sorted(files):
            if not name.endswith(".php"):
                continue
            path = os.path.join(root, name)
            text = open(path, encoding="utf-8").read()
            for m in CALL.finditer(text):
                func, a, b, c = m.group(1), m.group(2), m.group(3), m.group(4)
                line = text.count("\n", 0, m.start()) + 1
                ref = os.path.relpath(path, src) + ":" + str(line)
                if func == "_x":
                    msgid, ctx, plural, dom = a, b, None, c
                elif func in ("_n", "_n_noop"):
                    msgid, plural, ctx = a, b, None
                    rest = text[m.end(): m.end() + 200]
                    dm = re.search(STR, rest)
                    dom = dm.group(1) if dm else None
                else:
                    msgid, ctx, plural, dom = a, None, None, b
                if dom != domain:
                    continue
                key = (ctx, unescape(msgid))
                e = entries.setdefault(key, {"refs": [], "plural": unescape(plural) if plural else None})
                e["refs"].append(ref)
    return entries


def write_pot(entries, domain, out):
    with open(out, "w", encoding="utf-8") as f:
        f.write('msgid ""\nmsgstr ""\n')
        f.write('"Project-Id-Version: %s\\n"\n"MIME-Version: 1.0\\n"\n"Content-Type: text/plain; charset=UTF-8\\n"\n"Content-Transfer-Encoding: 8bit\\n"\n"X-Domain: %s\\n"\n\n' % (domain, domain))
        for (ctx, msgid), e in entries.items():
            f.write("#: " + " ".join(e["refs"][:4]) + "\n")
            if ctx:
                f.write('msgctxt "%s"\n' % po_escape(ctx))
            f.write('msgid "%s"\n' % po_escape(msgid))
            if e["plural"]:
                f.write('msgid_plural "%s"\nmsgstr[0] ""\nmsgstr[1] ""\n\n' % po_escape(e["plural"]))
            else:
                f.write('msgstr ""\n\n')


if __name__ == "__main__":
    src, domain, out = sys.argv[1:4]
    ents = extract(src, domain)
    write_pot(ents, domain, out)
    print("%d strings -> %s" % (len(ents), out))
