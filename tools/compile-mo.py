#!/usr/bin/env python3
"""Compile a gettext .po file into a binary .mo file.

This small helper exists so the plugin can ship a compiled pt_BR.mo even in
environments where GNU gettext (msgfmt) is not installed.
"""

from __future__ import annotations

import struct
import sys
from pathlib import Path


def parse_po(path: Path) -> dict[str, str]:
    entries: dict[str, str] = {}
    msgid: str | None = None
    msgstr: str | None = None
    target: str | None = None

    def flush() -> None:
        nonlocal msgid, msgstr
        if msgid is not None and msgstr is not None:
            entries[msgid] = msgstr
        msgid = None
        msgstr = None

    for raw_line in path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()

        if not line:
            flush()
            target = None
            continue
        if line.startswith("#"):
            continue
        if line.startswith("msgid "):
            if msgid is not None and msgstr is not None:
                flush()
            msgid = _unquote(line[6:])
            target = "msgid"
            continue
        if line.startswith("msgstr "):
            msgstr = _unquote(line[7:])
            target = "msgstr"
            continue
        if line.startswith('"') and target is not None:
            value = _unquote(line)
            if target == "msgid":
                msgid = (msgid or "") + value
            elif target == "msgstr":
                msgstr = (msgstr or "") + value

    flush()
    return entries


def _unquote(value: str) -> str:
    value = value.strip()
    if len(value) >= 2 and value[0] == '"' and value[-1] == '"':
        value = value[1:-1]
    return (
        value.replace("\\n", "\n")
        .replace("\\t", "\t")
        .replace("\\r", "\r")
        .replace('\\"', '"')
        .replace("\\\\", "\\")
    )


def compile_mo(entries: dict[str, str]) -> bytes:
    if "" not in entries:
        entries[""] = (
            "Content-Type: text/plain; charset=UTF-8\n"
            "Language: pt_BR\n"
            "Plural-Forms: nplurals=2; plural=(n > 1);\n"
        )

    keys = sorted(entries)
    original_table_offset = 28
    translation_table_offset = original_table_offset + 8 * len(keys)
    data_offset = translation_table_offset + 8 * len(keys)

    original_data = bytearray()
    translation_data = bytearray()
    original_entries = []
    translation_entries = []

    for key in keys:
        encoded = key.encode("utf-8")
        original_entries.append((len(encoded), data_offset + len(original_data)))
        original_data.extend(encoded)
        original_data.append(0)

    translation_data_offset = data_offset + len(original_data)

    for key in keys:
        encoded = entries[key].encode("utf-8")
        translation_entries.append((len(encoded), translation_data_offset + len(translation_data)))
        translation_data.extend(encoded)
        translation_data.append(0)

    header = struct.pack(
        "<7I",
        0x950412DE,
        0,
        len(keys),
        original_table_offset,
        translation_table_offset,
        0,
        0,
    )
    original_table = b"".join(struct.pack("<2I", length, offset) for length, offset in original_entries)
    translation_table = b"".join(
        struct.pack("<2I", length, offset) for length, offset in translation_entries
    )

    return bytes(header + original_table + translation_table + original_data + translation_data)


def main() -> int:
    if len(sys.argv) != 3:
        print(f"Uso: {sys.argv[0]} <arquivo.po> <arquivo.mo>", file=sys.stderr)
        return 1

    source = Path(sys.argv[1])
    destination = Path(sys.argv[2])

    entries = parse_po(source)
    destination.write_bytes(compile_mo(entries))
    print(f"{destination}: {len(entries)} entradas compiladas")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
