"""
UAT lanjutan: alur notulensi (Draft->Approved->Forwarded), retensi arsip,
dan restore backup.
"""
import subprocess, os, re, sqlite3, zipfile

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []

def cek(n, ok, d=""):
    HASIL.append((n, bool(ok), d))
    print(("  PASS  " if ok else "  FAIL  ") + n + ((" | " + d) if d else ""))

def curl(a):
    return subprocess.run(["curl","-s","--max-time","60"]+a, capture_output=True, text=True, errors="ignore").stdout

def login(u, suffix=""):
    jar = TMP + f"/x{suffix}_{u}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={t}&username={u}&password=password"])
    return jar

def tok(jar, path):
    for p in [path, "/app", ""]:
        h = curl(["-b", jar, U + ("/" + p if p else "")])
        m = re.search(r'name="csrf-token" content="([^"]+)"', h)
        if m: return m.group(1)
    return ""

def post(jar, path, data, form=None):
    if form:
        h = curl(["-b", jar, U + form])
        m = re.search(r'name="csrf-token" content="([^"]+)"', h)
        if m:
            data = {**data, "_token": m.group(1)}
    args = ["-b", jar, "-c", jar, "--max-time", "60", "-X", "POST", U + path]
    for k, v in data.items():
        args += ["-d", f"{k}={v}"]
    out = subprocess.run(["curl","-s"]+args, capture_output=True, text=True, errors="ignore").stdout
    return out

def db(): return sqlite3.connect(DB)

print("=" * 72)
print("UAT NOTULENSI LANJUTAN / RETENSI / RESTORE")
print("=" * 72)

adm = login("admin")
uid_adm = db().execute("select id from users where username='admin'").fetchone()[0]
uid_dir = db().execute("select id from users where username='dirut'").fetchone()[0]

# ============================================================ NOTULENSI
print("\n[A] Alur notulensi")
with db() as con:
    con.execute("delete from notulensis where agenda like 'UAT%'")
    con.execute("""insert into notulensis (tanggal, tempat, agenda, pimpinan_rapat, notulis_id,
        peserta, isi_notulensi, status, created_by, created_at, updated_at)
        values (date('now'),'Ruang UAT','UAT Alur Notulensi','Direktur Utama',?,
        ?, 'Isi rapat uji','Draft',?,datetime('now'),datetime('now'))""",
        (uid_adm, '["Kepala Bagian 1","Staf 1"]', uid_adm))
    con.commit()
    nid = con.execute("select id from notulensis where agenda='UAT Alur Notulensi'").fetchone()[0]
print(f"   notulensi uji id={nid}")

# Draft -> Pending Approval
post(adm, f"/app/notulensi/{nid}/ajukan", {}, form=f"/app/notulensi/{nid}")
st = db().execute("select status from notulensis where id=?", (nid,)).fetchone()[0]
cek("Draft -> Pending Approval", st == "Pending Approval", f"status={st}")

# Pending -> Approved
post(adm, f"/app/notulensi/{nid}/setujui", {}, form=f"/app/notulensi/{nid}")
row = db().execute("select status, approved_by, approved_at from notulensis where id=?", (nid,)).fetchone()
cek("Pending -> Approved", row[0] == "Approved", f"status={row[0]}")
cek("pengesahan tercatat", row[1] is not None and row[2] is not None, f"oleh={row[1]} pada={row[2]}")

# Approved -> Forwarded (peserta diterjemahkan ke user)
post(adm, f"/app/notulensi/{nid}/teruskan", {}, form=f"/app/notulensi/{nid}")
st = db().execute("select status from notulensis where id=?", (nid,)).fetchone()[0]
shared = db().execute("select count(*) from notulensi_user where notulensi_id=?", (nid,)).fetchone()[0]
cek("Approved -> Forwarded", st == "Forwarded", f"status={st}")
cek("peserta terdaftar sebagai penerima (2 orang, bukan semua)", shared == 2, f"penerima={shared}")

# staf tidak boleh menyetujui notulensi orang lain
stf = login("staf1")
with db() as con:
    con.execute("update notulensis set status='Pending Approval' where id=?", (nid,))
    con.commit()
post(stf, f"/app/notulensi/{nid}/setujui", {}, form=f"/app/notulensi/{nid}")
after = db().execute("select status from notulensis where id=?", (nid,)).fetchone()[0]
cek("staf DITOLAK menyetujui", after == "Pending Approval", f"status={after}")

# ============================================================ RETENSI
print("\n[B] Retensi arsip")
with db() as con:
    k = con.execute("select id from klasifikasi_arsips limit 1").fetchone()
    if not k:
        con.execute("insert into klasifikasi_arsips (kode,nama,level,created_at,updated_at) values ('UAT-01','Klasifikasi Uji',1,datetime('now'),datetime('now'))")
        con.commit()
        k = con.execute("select id from klasifikasi_arsips limit 1").fetchone()
    con.execute("delete from arsips where nomor_arsip like 'UAT-RET%'")
    con.execute("delete from jadwal_retensi_arsips where klasifikasi_arsip_id=?", (k[0],))
    con.execute("""insert into jadwal_retensi_arsips
        (klasifikasi_arsip_id, retensi_aktif, retensi_inaktif, keterangan_penyusutan, created_at, updated_at)
        values (?,2,3,'Musnah',datetime('now'),datetime('now'))""", (k[0],))
    con.commit()
    kid = k[0]

for tahun, label in [("2024", "baru"), ("2015", "lama")]:
    with db() as con:
        con.execute("""insert into arsips (klasifikasi_arsip_id, nomor_arsip, nama_berkas,
            tingkat_perkembangan, sifat_arsip, tanggal_cipta, status_arsip, created_at, updated_at)
            values (?,?,?,?,?,?,?,datetime('now'),datetime('now'))""",
            (kid, f"UAT-RET-{tahun}", f"Berkas {tahun}", "Asli", "Biasa", f"{tahun}-06-01", "Aktif"))
        con.commit()

code_php = r'''<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (App\Models\Arsip::where("nomor_arsip","like","UAT-RET%")->get() as $a) {
    echo $a->nomor_arsip, " fase=", $a->fase_retensi, "\n";
}
'''
open("D:/Projects/carik2/tools/_ret.php","w",encoding="utf-8").write(code_php)
r = subprocess.run(["C:/Users/IT-LAPTOP/AppData/Local/php85/php.exe","tools/_ret.php"],cwd="D:/Projects/carik2",capture_output=True,text=True)
print("   ", r.stdout.replace("\n","; ")[:200])
fase_baru = re.search(r"UAT-RET-2024 fase=(\w+)", r.stdout)
fase_lama = re.search(r"UAT-RET-2015 fase=(\w+)", r.stdout)
cek("arsip baru berfase Aktif", bool(fase_baru) and fase_baru.group(1) == "Aktif", f"fase={fase_baru.group(1) if fase_baru else '-'}")
cek("arsip lama berfase lanjut", bool(fase_lama) and fase_lama.group(1) != "Aktif", f"fase={fase_lama.group(1) if fase_lama else '-'}")

# ============================================================ RESTORE
print("\n[C] Restore backup (paling akhir: menimpa seluruh database)")
backups = [f for f in os.listdir("D:/Projects/carik2/storage/app/backups") if f.startswith("backup-")]
cek("ada berkas backup", len(backups) > 0, f"jumlah={len(backups)}")

if backups:
    newest = sorted(backups)[-1]
    with zipfile.ZipFile("D:/Projects/carik2/storage/app/backups/" + newest) as z:
        cek("zip memuat database.sqlite", "database.sqlite" in z.namelist(), f"entri={z.namelist()[:3]}")

    _c = db(); before = _c.execute("select count(*) from users").fetchone()[0]; _c.close()
    # PENTING: restore menimpa seluruh berkas database. Uji dijalankan pada
    # SALINAN supaya data dev (dan tabel baru dari migrasi) tidak ikut hilang.
    import shutil
    salinan = DB + ".ujirestore"
    shutil.copy(DB, salinan)
    r = subprocess.run(["C:/Users/IT-LAPTOP/AppData/Local/php85/php.exe","artisan","carik:restore",newest,
                        "--force","--database="+salinan],
                       cwd="D:/Projects/carik2", capture_output=True, text=True)
    ok = "dipulihkan" in (r.stdout or "")
    after = None
    try:
        after = sqlite3.connect(salinan).execute("select count(*) from users").fetchone()[0]
    except Exception:
        pass
    cek("restore berjalan", ok, (r.stdout or r.stderr)[-120:].replace("\n"," "))
    cek("database bisa dibaca sesudah restore", after is not None, f"users={after} (sebelum={before})")

print("\n" + "=" * 72)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok: print(f"  GAGAL: {n} | {d}")
print("=" * 72)
