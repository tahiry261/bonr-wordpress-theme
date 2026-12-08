"""Reconstruit bonr.zip et met a jour update.json depuis la version de style.css.

Le paquet est reproductible : ordre, horodatages, permissions et compression sont
fixes, donc deux executions sur deux machines produisent un fichier identique au
bit pres. C'est ce qui permet a l'integration continue de verifier que le ZIP
versionne correspond bien aux sources.
"""
import json
import re
import zipfile
from pathlib import Path

FIXED_DATE = (2026, 1, 1, 0, 0, 0)

ROOT = Path(__file__).resolve().parent.parent
THEME = ROOT / "bonr"
ZIP = ROOT / "bonr.zip"
MANIFEST = ROOT / "update.json"


def version_from_css():
    for line in (THEME / "style.css").read_text(encoding="utf-8").splitlines():
        if line.startswith("Version:"):
            return line.split(":", 1)[1].strip()
    raise SystemExit("Version introuvable dans bonr/style.css")


def version_from_php():
    for line in (THEME / "functions.php").read_text(encoding="utf-8").splitlines():
        if "BONR_VERSION" in line and "define(" in line:
            for part in line.split("'"):
                bits = part.split(".")
                if len(bits) == 3 and all(b.isdigit() for b in bits):
                    return part
    return ""


def main():
    ver = version_from_css()
    php = version_from_php()
    if php and php != ver:
        raise SystemExit("Versions divergentes : style.css=%s, functions.php=%s" % (ver, php))

    with zipfile.ZipFile(ZIP, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for p in sorted(THEME.rglob("*"), key=lambda q: q.relative_to(THEME).as_posix()):
            if not p.is_file():
                continue
            info = zipfile.ZipInfo("bonr/" + p.relative_to(THEME).as_posix(), FIXED_DATE)
            info.compress_type = zipfile.ZIP_DEFLATED
            info.create_system = 0
            info.external_attr = 0o644 << 16
            z.writestr(info, p.read_bytes(), compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)

    data = json.loads(MANIFEST.read_text(encoding="utf-8"))
    data["version"] = ver
    MANIFEST.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    print("OK : bonr.zip et update.json en version", ver)


if __name__ == "__main__":
    main()
