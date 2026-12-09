#!/usr/bin/env python3
"""Compile .po files into .mo (replacement for gettext's msgfmt, standard library only).

Usage: python3 tools/i18n/compile_mo.py file1.po [file2.po ...]
Poedit or Loco Translate (free WordPress plugin) do the same when you edit translations.
"""
import ast
import struct
import sys


def parse_po(path):
    messages = {}
    entry = {}
    key = None

    def flush():
        if "msgid" in entry:
            msgid = entry["msgid"]
            if "msgctxt" in entry:
                msgid = entry["msgctxt"] + "\x04" + msgid
            if "msgid_plural" in entry:
                msgid = msgid + "\x00" + entry["msgid_plural"]
                strs = [entry.get("msgstr[%d]" % i, "") for i in range(10) if "msgstr[%d]" % i in entry]
                value = "\x00".join(strs)
                if any(strs):
                    messages[msgid] = value
            else:
                value = entry.get("msgstr", "")
                if value or msgid == "":
                    messages[msgid] = value

    for raw in open(path, encoding="utf-8"):
        line = raw.strip()
        if not line or line.startswith("#"):
            if not line and entry:
                flush()
                entry = {}
            continue
        if line.startswith('"'):
            entry[key] += ast.literal_eval(line)
            continue
        key, _, rest = line.partition(" ")
        if key == "msgid" and "msgid" in entry and ("msgstr" in entry or "msgstr[0]" in entry):
            flush()
            entry = {}
        entry[key] = ast.literal_eval(rest)
    flush()
    return messages


def write_mo(messages, path):
    keys = sorted(messages)
    ids = b""
    strs = b""
    offsets = []
    for k in keys:
        kb = k.encode("utf-8")
        vb = messages[k].encode("utf-8")
        offsets.append((len(ids), len(kb), len(strs), len(vb)))
        ids += kb + b"\x00"
        strs += vb + b"\x00"
    n = len(keys)
    keystart = 7 * 4 + 16 * n
    valuestart = keystart + len(ids)
    koffsets = []
    voffsets = []
    for o1, l1, o2, l2 in offsets:
        koffsets += [l1, o1 + keystart]
        voffsets += [l2, o2 + valuestart]
    output = struct.pack("Iiiiiii", 0x950412DE, 0, n, 7 * 4, 7 * 4 + n * 8, 0, 0)
    output += struct.pack("%di" % len(koffsets), *koffsets)
    output += struct.pack("%di" % len(voffsets), *voffsets)
    output += ids + strs
    open(path, "wb").write(output)


if __name__ == "__main__":
    for po in sys.argv[1:]:
        msgs = parse_po(po)
        write_mo(msgs, po[:-3] + ".mo")
        print("%s: %d messages" % (po[:-3] + ".mo", len(msgs) - 1))
