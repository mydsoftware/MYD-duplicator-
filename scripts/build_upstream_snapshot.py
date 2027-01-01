#!/usr/bin/env python3
"""Create a deterministic ZIP of the immutable Duplicator Lite upstream snapshot."""
from __future__ import annotations
import argparse
import hashlib
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "vendor/upstream/duplicator-lite"
FIXED_TIME = (2020, 1, 1, 0, 0, 0)

def build(output: Path) -> tuple[int, str]:
    if not SOURCE.is_dir():
        raise SystemExit(f"Missing upstream source: {SOURCE}")
    output.parent.mkdir(parents=True, exist_ok=True)
    count = 0
    with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9, strict_timestamps=True) as archive:
        for path in sorted(p for p in SOURCE.rglob("*") if p.is_file()):
            relative = Path("duplicator") / path.relative_to(SOURCE)
            info = zipfile.ZipInfo(relative.as_posix(), date_time=FIXED_TIME)
            info.compress_type = zipfile.ZIP_DEFLATED
            info.create_system = 3
            info.external_attr = (0o100644 & 0xFFFF) << 16
            info.flag_bits |= 0x800
            archive.writestr(info, path.read_bytes(), compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)
            count += 1
    digest = hashlib.sha256(output.read_bytes()).hexdigest()
    return count, digest

def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--output", required=True, type=Path)
    args = parser.parse_args()
    count, digest = build(args.output)
    print(f"files={count}")
    print(f"sha256={digest}")
    if count != 1990:
        raise SystemExit(f"Unexpected file count: {count}; expected 1990")
    with zipfile.ZipFile(args.output) as archive:
        names = archive.namelist()
        if "duplicator/duplicator.php" not in names:
            raise SystemExit("Plugin entrypoint missing from ZIP")
        bad = archive.testzip()
        if bad:
            raise SystemExit(f"ZIP CRC check failed: {bad}")
    print("Deterministic upstream ZIP built and CRC-validated.")

if __name__ == "__main__":
    main()
