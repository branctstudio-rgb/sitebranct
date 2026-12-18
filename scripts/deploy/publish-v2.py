"""Publish the approved site-v2 subset. Only .htaccess is replaced in place."""
from ftplib import FTP_TLS, error_perm
from io import BytesIO
from pathlib import Path
import ipaddress
import json
import os
import re
import socket
import ssl
import sys
import time
import urllib.request
from urllib.parse import urlsplit

DOMAIN = "/domains/branct.com"
WEB = DOMAIN + "/public_html"
HISTORY = DOMAIN + "/branct-releases"
ACTIVE = WEB + "/.htaccess"
MANIFEST = Path(__file__).resolve().parents[2] / "deploy/publish-manifest.json"


def prepare(root, version):
    if not re.fullmatch(r"[a-f0-9]{40}-[0-9]+-[0-9]+", version):
        raise ValueError("Invalid release ID")
    public = "/branct-static/" + version
    private = HISTORY + "/" + version
    paths = sorted(p.relative_to(root).as_posix() for p in root.rglob("*") if p.is_file())
    allowed = [x[8:] for x in json.loads(MANIFEST.read_text())["files"] if x.startswith("site-v2/")]
    if paths != allowed:
        raise ValueError("Unexpected release contents")
    files = {}
    for path in paths:
        data = (root / path).read_bytes()
        if path == "www/.htaccess":
            if data.count(b" index.php [END]") != 2:
                raise ValueError("Invalid rewrite template")
            routes = data.replace(b" index.php [END]", f" {public[1:]}/index.php [END]".encode())
        elif path.startswith("www/assets/"):
            if not re.fullmatch(r"www/assets/[\w-]+\.(css|js|png|svg|webp|woff2|txt)", path):
                raise ValueError("Unexpected asset")
            files[WEB + public + "/" + path[4:]] = data
        elif path.startswith(("app/", "content/")) or path == "www/index.php":
            if path.endswith(".php"):
                data = data.replace(b"/assets/", (public + "/assets/").encode())
            files[private + "/" + path] = data
        else:
            raise ValueError("Unrecognised deployment path")
    files[WEB + public + "/index.php"] = f"""<?php
ini_set('display_errors','0');
$base=dirname(__DIR__,3);
define('BRANCT_VAR',$base.'/branct-var');
if(PHP_VERSION_ID<80400 || !is_writable(BRANCT_VAR)){{http_response_code(503);exit;}}
if(str_starts_with($_SERVER['REQUEST_URI'],'/branct-static/')){{
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    $_SERVER['REQUEST_URI']='/pt/crm/';
}}
require $base.'/branct-releases/{version}/www/index.php';
""".encode()
    return files, routes


def connect():
    host = os.environ["FTP_HOST"]
    address = socket.gethostbyname(host)
    if address not in socket.gethostbyname_ex("ftp.branct.com")[2]:
        raise RuntimeError("Unexpected destination for branct.com")
    ftp = FTP_TLS(context=ssl.create_default_context(), timeout=30)
    ftp.connect(str(ipaddress.ip_address(address)))
    # Hostinger shared FTPS presents a certificate for hstgr.io on the origin IP.
    ftp.host = "hstgr.io"
    ftp.auth()
    ftp.login(os.environ["FTP_USER"], os.environ["FTP_PASS"])
    ftp.prot_p()
    ftp.cwd(WEB)
    return ftp


def read(ftp, path):
    output = BytesIO()
    ftp.retrbinary("RETR " + path, output.write)
    return output.getvalue()


def store(ftp, path, data):
    ftp.storbinary("STOR " + path, BytesIO(data))
    if read(ftp, path) != data:
        raise RuntimeError("Remote file verification failed")


def mkdir(ftp, path):
    try:
        ftp.mkd(path)
    except error_perm:
        ftp.cwd(path)


def check(url, *markers):
    for attempt in range(3):
        try:
            return check_once(url, *markers)
        except (OSError, RuntimeError):
            if attempt == 2:
                raise
            time.sleep(2)


class InstitutionalRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        target = urlsplit(newurl)
        if target.scheme != "https" or target.netloc not in ("branct.com", "www.branct.com"):
            raise RuntimeError("Unexpected redirect outside the institutional site")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def check_once(url, *markers):
    with urllib.request.build_opener(InstitutionalRedirect()).open(url, timeout=20) as response:
        body = response.read()
        if response.status != 200 or not response.url.startswith("https://branct.com/"):
            raise RuntimeError("Unexpected public destination")
        if any(m.encode() not in body for m in markers):
            raise RuntimeError("Unexpected response from " + url)


def validate_previous(old, routes, version):
    # Refuse to overwrite unknown hosting rules. Accept the tracked legacy rules
    # or the same reviewed v2 template pinned to a different release.
    legacy = (MANIFEST.parents[1] / ".htaccess").read_bytes()
    if old and old.replace(b"\r\n", b"\n") == legacy.replace(b"\r\n", b"\n"):
        return
    match = re.search(rb"branct-static/([a-f0-9]{40}-[0-9]+-[0-9]+)/index\.php", old)
    if not match or old != routes.replace(version.encode(), match[1]):
        raise RuntimeError("Unrecognised active rules; review the hosting configuration first")


def publish(root, version):
    files, routes = prepare(root, version)
    folder = HISTORY + "/" + version
    active_path = "/branct-static/" + version
    base = "https://branct.com"
    with connect() as ftp:
        old = read(ftp, ACTIVE)
        validate_previous(old, routes, version)
        for path in (HISTORY, DOMAIN + "/branct-var", WEB + "/branct-static"):
            mkdir(ftp, path)
        ftp.mkd(folder)
        ftp.mkd(WEB + active_path)
        directories = {folder, WEB + active_path}
        for path, data in files.items():
            parent = path.rsplit("/", 1)[0]
            if parent not in directories:
                ftp.mkd(parent)
                directories.add(parent)
            store(ftp, path, data)
        store(ftp, folder + "/previous.htaccess", old)
        store(ftp, folder + "/next.htaccess", routes)
        check(base + active_path + "/index.php", active_path, 'data-page="crm"', 'data-preview="0"')
        check(base + active_path + "/assets/styles.css", "--ink:")
        if read(ftp, ACTIVE) != old:
            raise RuntimeError("Concurrent change to site rules")
        # Rename on the same filesystem, never remove the live file first.
        try:
            ftp.rename(folder + "/next.htaccess", ACTIVE)
            if read(ftp, ACTIVE) != routes:
                raise RuntimeError("Rules were not activated")
            for path in ["/", "/index.html", "/contactos.html", "/automacao-ia.html",
                         "/politica-privacidade.html", "/blog.html", "/landing-page.html",
                         "/servicos.html", "/processo.html", "/pt/", "/it/", "/en/", "/hr/", "/pt/websites/",
                         "/pt/crm/", "/pt/automacao/", "/pt/portfolio/", "/pt/blog/",
                         "/crm-gestao.html", "/website-premium.html"]:
                check(base + path + "?release=" + version, active_path, 'data-preview="0"')
            check("https://www.branct.com/pt/?release=" + version, active_path)
            check(base + "/robots.txt?release=" + version, "Sitemap: https://branct.com/sitemap.xml")
            check(base + "/sitemap.xml?release=" + version, "<loc>https://branct.com/hr/crm/</loc>")
        except BaseException:
            with connect() as recovery:
                live = read(recovery, ACTIVE)
                if live == routes:
                    store(recovery, folder + "/restore.htaccess", old)
                    recovery.rename(folder + "/restore.htaccess", ACTIVE)
                    if read(recovery, ACTIVE) != old:
                        raise RuntimeError("Restoration requires operator intervention")
                    check(base + "/?restored=" + version, "<html")
                    print("Previous rules restored byte-for-byte; home responds over HTTPS")
                elif live != old:
                    raise RuntimeError("Concurrent change detected, manual verification needed")
            raise
    print("Verified branct.com release", version)


if __name__ == "__main__":
    if os.environ.get("GITHUB_REF") != "refs/heads/main" or os.environ.get("GITHUB_REPOSITORY") != "branctstudio-rgb/sitebranct":
        sys.exit("Only the main branch of the official repository can publish")
    publish(Path(sys.argv[1]), "-".join(os.environ[x] for x in ("GITHUB_SHA", "GITHUB_RUN_ID", "GITHUB_RUN_ATTEMPT")))
