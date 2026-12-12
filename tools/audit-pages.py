"""
Audit menyeluruh: enumerasi SEMUA GET route per panel, ukur status + waktu respons.
Hasil ditulis ke JSON agar bisa dianalisis terpisah.
"""
import subprocess, re, os, json, time, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
OUT = "D:/Projects/carik2/tools/audit-hasil.json"

def curl(args, timeout="30"):
    r = subprocess.run(["curl","-s","-w","\\n%{http_code} %{time_total}"] + args,
                       capture_output=True, text=True, errors="ignore", timeout=int(timeout)+10)
    return r.stdout

def login(user, pw="password"):
    jar = TMP + f"/aud_{user}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", os.devnull, "-X", "POST", U + "/login",
          "-d", f"_token={t}&username={user}&password={pw}"])
    return jar

def get(jar, path):
    out = curl(["-b", jar, U + path])
    lines = out.rstrip().split("\n")
    meta = lines[-1].split() if lines else ["0","0"]
    body = "\n".join(lines[:-1])
    try:
        code, dur = int(meta[0]), float(meta[1])
    except Exception:
        code, dur = 0, 0.0
    return code, dur, body

# --------- ambil daftar route GET yang bisa dikunjungi ---------
rj = subprocess.run(["C:/Users/IT-LAPTOP/AppData/Local/php85/php.exe","artisan","route:list","--json"],
                    cwd="D:/Projects/carik2", capture_output=True, text=True)
routes = json.loads(rj.stdout)

def bisa(url):
    if not url: return False
    if "{" in url: return False
    if url.endswith("/create"): return True
    return True

kunjungi = []
for r in routes:
    if "GET" not in r["method"]:
        continue
    u = r["uri"]
    if u.startswith("_") or u.startswith("livewire") or u.startswith("storage"):
        continue
    kunjungi.append({"uri": u, "name": r.get("name"), "action": r.get("action")})

print("total route GET relevan:", len(kunjungi))

hasil = {}
for user, panel_prefix in [("admin", ["superadmin","admin","app"]),
                           ("staf1", ["app"]),
                           ("dirut", ["app"]),
                           ("superadmin", ["superadmin"])]:
    jar = login(user)
    rows = []
    for r in kunjungi:
        u = r["uri"]
        if "{" in u:
            continue
        if not any(u == p or u.startswith(p + "/") for p in panel_prefix) and u not in ("","login","offline"):
            continue
        path = "/" + u if u else "/"
        code, dur, body = get(jar, path)
        rows.append({"path": path, "code": code, "detik": round(dur, 3),
                     "panjang": len(body),
                     "error500": ("Server Error" in body or "Whoops" in body),
                     "title": (re.search(r"<title>([^<]{0,80})", body).group(1) if "<title>" in body else "")})
        line = f"{code:>4} {dur:6.2f}s {len(body):>7}  {path}"
        if code >= 500 or code == 0 or dur > 2:
            line += "   <-- PERHATIAN"
        print(f"  [{user:10s}] {line}")
    hasil[user] = rows

json.dump(hasil, open(OUT, "w", encoding="utf-8"), indent=1, ensure_ascii=False)
print("\nhasil disimpan:", OUT)
tot = sum(len(v) for v in hasil.values())
err = sum(1 for v in hasil.values() for x in v if x["code"] >= 500)
lambat = sum(1 for v in hasil.values() for x in v if x["detik"] > 2)
print(f"RINGKAS: {tot} halaman diuji | 5xx: {err} | > 2s: {lambat}")
