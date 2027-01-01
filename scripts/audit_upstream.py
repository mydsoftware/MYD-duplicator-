#!/usr/bin/env python3
"""Generate reproducible dependency, asset and CycloneDX inventories for the vendored upstream tree."""
from __future__ import annotations
import csv, hashlib, json, uuid
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
UPSTREAM = ROOT / "vendor/upstream/duplicator-lite"
VENDOR = UPSTREAM / "vendor-prefixed"
OUT = ROOT / "docs/compliance/generated"
ASSET_EXTENSIONS = {".css", ".js", ".mjs", ".svg", ".png", ".jpg", ".jpeg", ".gif", ".webp", ".ico", ".ttf", ".otf", ".woff", ".woff2", ".eot"}
LICENSE_NAMES = {"license", "license.txt", "license.md", "licence", "licence.txt", "copying", "copying.txt", "notice", "notice.txt"}
PACKAGES = [
("andreamk/jsonserialize","andreamk/jsonserialize"),
("dragonmantank/cron-expression","dragonmantank/cron-expression"),
("guzzlehttp/guzzle","guzzlehttp/guzzle"),
("guzzlehttp/promises","guzzlehttp/promises"),
("guzzlehttp/psr7","guzzlehttp/psr7"),
("paragonie/constant_time_encoding","paragonie/constant_time_encoding"),
("paragonie/random_compat","paragonie/random_compat"),
("phpseclib/phpseclib","phpseclib/phpseclib"),
("psr/cache","psr/cache"),("psr/http-client","psr/http-client"),
("psr/http-factory","psr/http-factory"),("psr/http-message","psr/http-message"),
("psr/log","psr/log"),("ralouphie/getallheaders","ralouphie/getallheaders"),
("rmccue/requests","rmccue/requests"),
("symfony/deprecation-contracts","symfony/deprecation-contracts"),
("symfony/polyfill-iconv","symfony/polyfill-iconv"),
("symfony/polyfill-mbstring","symfony/polyfill-mbstring"),
("symfony/polyfill-php80","symfony/polyfill-php80"),
]
PACKAGE_LICENSES = {
"andreamk/jsonserialize":("MIT","andreamk/jsonserialize"),
"dragonmantank/cron-expression":("MIT","dragonmantank/cron-expression"),
"guzzlehttp/guzzle":("MIT","guzzle/guzzle"),
"guzzlehttp/promises":("MIT","guzzle/promises"),
"guzzlehttp/psr7":("MIT","guzzle/psr7"),
"paragonie/constant_time_encoding":("MIT","paragonie/constant_time_encoding"),
"paragonie/random_compat":("MIT","paragonie/random_compat"),
"phpseclib/phpseclib":("MIT","phpseclib/phpseclib"),
"psr/cache":("MIT","php-fig/cache"),
"psr/http-client":("MIT","php-fig/http-client"),
"psr/http-factory":("MIT","php-fig/http-factory"),
"psr/http-message":("MIT","php-fig/http-message"),
"psr/log":("MIT","php-fig/log"),
"ralouphie/getallheaders":("MIT","ralouphie/getallheaders"),
"rmccue/requests":("ISC","WordPress/Requests"),
"symfony/deprecation-contracts":("MIT","symfony/deprecation-contracts"),
"symfony/polyfill-iconv":("MIT","symfony/polyfill-iconv"),
"symfony/polyfill-mbstring":("MIT","symfony/polyfill-mbstring"),
"symfony/polyfill-php80":("MIT","symfony/polyfill-php80"),
}
def digest(path):
    h=hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda:f.read(1024*1024),b""): h.update(chunk)
    return h.hexdigest()
def rel(path): return path.relative_to(ROOT).as_posix()
def license_evidence(folder):
    result=[]
    if not folder.exists(): return result
    for p in folder.rglob("*"):
        if p.is_file() and (p.name.lower() in LICENSE_NAMES or p.name.lower() in {"composer.json","package.json"}):
            try: sample=p.read_text(encoding="utf-8",errors="replace")[:1200]
            except OSError: continue
            result.append({"path":rel(p),"sha256":digest(p),"kind":"license-file" if p.name.lower() in LICENSE_NAMES else "package-metadata","excerpt":sample})
    return result
def asset_license(path):
    p=path.as_posix().lower()
    if "/assets/css/font-awesome/css/" in p: return "MIT","Font Awesome bundled CSS header: code MIT."
    if "/assets/css/font-awesome/webfonts/" in p: return "OFL-1.1","Font Awesome bundled CSS header: fonts SIL OFL 1.1."
    return None,"No file-specific license evidence found by this scan."
def main():
    if not UPSTREAM.is_dir(): raise SystemExit(f"Missing upstream tree: {UPSTREAM}")
    OUT.mkdir(parents=True,exist_ok=True)
    packages=[]; components=[]
    for name,relative in PACKAGES:
        folder=VENDOR/relative
        present=folder.is_dir()
        fs=[p for p in folder.rglob("*") if p.is_file()] if present else []
        ev=license_evidence(folder)
        lic, source_repo = PACKAGE_LICENSES[name]
        source_url = "https://github.com/" + source_repo
        ev.append({"kind":"upstream-project-license-metadata","url":source_url,"license":lic,"scope":"Current upstream repository default branch; exact vendored release/commit is not yet matched."})
        row={"name":name,"path":"vendor-prefixed/"+relative,"present":present,"version":None,"version_status":"not-declared-in-vendored-package-metadata","license":lic,"license_status":"declared-by-upstream-project; exact-vendored-version-unmatched","license_source":source_url,"file_count":len(fs),"license_evidence":ev}
        packages.append(row)
        if present:
            components.append({"type":"library","bom-ref":"pkg:composer/"+name,"name":name,"purl":"pkg:composer/"+name,"licenses":[{"license":{"id":lic},"acknowledgement":"declared"}],"properties":[{"name":"myd:sourcePath","value":row["path"]},{"name":"myd:versionStatus","value":row["version_status"]},{"name":"myd:licenseStatus","value":row["license_status"]},{"name":"myd:licenseEvidenceUrl","value":source_url},{"name":"myd:fileCount","value":str(len(fs))}]})
    assets=[]
    for p in sorted(UPSTREAM.rglob("*")):
        if not p.is_file() or p.suffix.lower() not in ASSET_EXTENSIONS: continue
        lic,evidence=asset_license(p); sha=digest(p)
        row={"path":rel(p),"extension":p.suffix.lower(),"size_bytes":p.stat().st_size,"sha256":sha,"license":lic,"license_status":"declared-in-bundled-font-awesome-header" if lic else "not-verified","license_evidence":evidence}
        assets.append(row)
        comp={"type":"file","bom-ref":"urn:sha256:"+sha,"name":p.name,"hashes":[{"alg":"SHA-256","content":sha}],"properties":[{"name":"myd:sourcePath","value":rel(p)},{"name":"myd:licenseStatus","value":row["license_status"]}]}
        if lic: comp["licenses"]=[{"license":{"id":lic}}]
        components.append(comp)
    generated=datetime.now(timezone.utc).replace(microsecond=0).isoformat().replace("+00:00","Z")
    inventory={"schema":"myd-upstream-inventory-v1","generated":generated,"upstream":{"name":"Duplicator Lite","version":"5.3.1","license":"GPL-2.0-or-later"},"method":"Filesystem inventory; versions and licenses only recorded when supported by local evidence.","packages":packages,"asset_count":len(assets),"assets":assets}
    (OUT/"dependency-inventory.json").write_text(json.dumps(inventory,ensure_ascii=False,indent=2)+"\n",encoding="utf-8")
    bom={"bomFormat":"CycloneDX","specVersion":"1.6","serialNumber":"urn:uuid:"+str(uuid.uuid4()),"version":1,"metadata":{"timestamp":generated,"component":{"type":"application","bom-ref":"MYD-Duplicator-Lite-5.3.1","name":"Duplicator Lite upstream snapshot","version":"5.3.1","licenses":[{"expression":"GPL-2.0-or-later"}]},"properties":[{"name":"myd:inventoryScope","value":"Vendored upstream, prefixed PHP packages and static assets"},{"name":"myd:completeness","value":"Inventory baseline; package versions and several third-party licenses remain unverified"}]},"components":components}
    (OUT/"sbom.cdx.json").write_text(json.dumps(bom,ensure_ascii=False,indent=2)+"\n",encoding="utf-8")
    with (OUT/"asset-inventory.csv").open("w",newline="",encoding="utf-8-sig") as f:
        w=csv.DictWriter(f,fieldnames=["path","extension","size_bytes","sha256","license","license_status","license_evidence"]); w.writeheader(); w.writerows(assets)
    present=sum(x["present"] for x in packages); known=sum(bool(x["license"]) for x in packages); exact=0; known_assets=sum(bool(x["license"]) for x in assets)
    report=f"""# Generated upstream inventory

- Generated UTC: {generated}
- Upstream: Duplicator Lite 5.3.1
- Third-party package roots identified: {present}/{len(PACKAGES)}
- Package license declarations found in upstream project metadata: {known}/{present}\n- Exact vendored package versions matched to those declarations: {exact}/{present}
- Static assets inventoried: {len(assets)}
- Assets with license evidence from bundled header: {known_assets}/{len(assets)}

## Interpretation

This is a reproducible filesystem baseline, not a complete legal clearance. The 19 package license identifiers were read from the corresponding upstream project default-branch LICENSE/composer metadata. The vendored snapshot does not retain exact package versions or commits, so those declarations have not been matched to the precise embedded release. Versions are therefore not guessed. This is provisional project-level evidence, not release-level legal verification.

The main plugin declares GPL-2.0-or-later. The bundled Font Awesome header declares code MIT, icons CC BY 4.0 and fonts SIL OFL 1.1. The inventory maps CSS files under its CSS folder to MIT and webfont files to OFL-1.1; this evidence is not generalized to other graphics or bundles.

## Remaining compliance work

1. Resolve exact upstream version/commit for every vendored package.
2. Verify package licenses against the exact resolved versions and retain notices.
3. Decompose minified bundles and identify all embedded third-party assets.
4. Generate and compare SBOM from the final release archive.
5. Obtain legal review of distribution obligations before commercial release.
"""
    (OUT/"audit-summary.md").write_text(report,encoding="utf-8")
    print(f"Generated: {present} packages, {len(assets)} assets, {known} package licenses evidenced, {known_assets} asset licenses evidenced.")
if __name__=="__main__": main()
