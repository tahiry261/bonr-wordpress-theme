"""Reconstruit bonr.zip et met a jour update.json depuis la version de style.css."""
import json
import re
import zipfile
from pathlib import Path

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

    with zipfile.ZipFile(ZIP, "w", zipfile.ZIP_DEFLATED) as z:
        for p in sorted(THEME.rglob("*")):
            if p.is_file():
                z.write(p, "bonr/" + p.relative_to(THEME).as_posix())

    data = json.loads(MANIFEST.read_text(encoding="utf-8"))
    data["version"] = ver
    MANIFEST.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    print("OK : bonr.zip et update.json en version", ver)


if __name__ == "__main__":
    main()
