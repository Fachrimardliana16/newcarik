"""
UAT lanjutan Surat Keluar:
  A. Pengembalian (revisi) oleh direktur  -> surat kembali ke Draft
  B. Tanda tangan Plh (delegasi)          -> sah atas nama pejabat
  C. Delegasi kedaluwarsa                 -> ditolak
"""
import subprocess, os, re, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []

def cek(nama, ok, detail=""):
    HASIL.append((nama, bool(ok), detail))
    print(("  PASS  " if ok else "  FAIL  ") + nama + ((" | " + detail) if detail else ""))

def curl(a):
    return subprocess.run(["curl","-s","--max-time","40"]+a, capture_output=True, text=True, errors="ignore").stdout

def login(user):
    jar = TMP + f"/r_{user}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={t}&username={user}&password=password"])
    return jar

def tok(jar, path):
    """Ambil token dari halaman; jika halaman mengalihkan, pakai token dari daftar."""
    h = curl(["-b", jar, U + path])
    m = re.search(r'name="csrf-token" content="([^"]+)"', h)
    if m:
        return m.group(1)
    h = curl(["-b", jar, U + "/app/surat-keluar"])
    m = re.search(r'name="csrf-token" content="([^"]+)"', h)
    return m.group(1) if m else ""

def db(): return sqlite3.connect(DB)

def buat_surat(nomor, penandatangan, pembuat, jar_pembuat="staf1"):
    """Buat surat lewat HTTP supaya observer (QR otomatis) ikut berjalan."""
    j = login(jar_pembuat)
    t = tok(j, "/app/surat-keluar/create")
    subprocess.run(["curl","-s","-o","/dev/null","-b",j,"-c",j,"--max-time","40","-X","POST",
                    U+"/app/surat-keluar",
                    "-F", f"_token={t}", "-F", f"nomor_surat={nomor}",
                    "-F", "tanggal_surat=2026-12-12", "-F", "tujuan=Dinas Uji",
                    "-F", "perihal=Perihal Uji", "-F", "sifat=Biasa",
                    "-F", "isi_surat=Isi uji", "-F", f"penandatangan_id={penandatangan}"],
                   capture_output=True)
    with db() as con:
        return con.execute("select id from surat_keluars where nomor_surat=?", (nomor,)).fetchone()[0]

print("=" * 72)
print("UAT LANJUTAN — Revisi & Plh")
print("=" * 72)

drt = login("dirut")
stf = login("staf1")

with db() as con:
    uid_dir = con.execute("select id from users where username='dirut'").fetchone()[0]
    uid_staf = con.execute("select id from users where username='staf1'").fetchone()[0]
    uid_pelaksana = con.execute("select id from users where username='kabag1'").fetchone()[0]

# ============================================================ A. REVISI
print("\n[A] Direktur mengembalikan surat untuk revisi")
sid = buat_surat("SK/UAT/REV", uid_dir, uid_staf)
t = tok(drt, f"/app/surat-keluar/{sid}")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",drt,"-c",drt,"--max-time","40",
                    "-X","POST", U+f"/app/acc/surat-keluar/{sid}/return",
                    "-d", f"_token={t}&alasan=Nomor surat salah"],
                   capture_output=True, text=True)
with db() as con:
    st, catatan, tahap = con.execute("select status, catatan_revisi, status_surat_id from surat_keluars where id=?",
                                     (sid,)).fetchone()
    nama_tahap = con.execute("select nama from status_surats where id=?", (tahap,)).fetchone()
cek("pengembalian diterima (302)", r.stdout.strip() == "302", f"HTTP {r.stdout.strip()}")
cek("status jadi Revisi", st == "Revisi", f"status={st}")
cek("alasan tersimpan", catatan == "Nomor surat salah", f"catatan={catatan}")
cek("tahap kembali ke Draft", nama_tahap and nama_tahap[0] == "Draft", f"tahap={nama_tahap}")

# staf tidak boleh mengembalikan
sid2 = buat_surat("SK/UAT/REV2", uid_dir, uid_staf)
stf = login("staf1")            # sesi segar: buat_surat() memakai jar yang sama
t2 = tok(stf, "/app/surat-keluar")
r2 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",stf,"-c",stf,"--max-time","40",
                     "-X","POST", U+f"/app/acc/surat-keluar/{sid2}/return",
                     "-d", f"_token={t2}&alasan=Iseng"], capture_output=True, text=True)
with db() as con:
    st2 = con.execute("select status from surat_keluars where id=?", (sid2,)).fetchone()[0]
cek("staf DITOLAK mengembalikan", r2.stdout.strip() == "403" and st2 != "Revisi",
    f"HTTP {r2.stdout.strip()}, status={st2}")

# ============================================================ B. PLH
print("\n[B] Pelaksana harian (Plh) menandatangani atas nama direktur")
with db() as con:
    con.execute("delete from user_delegations where delegate_user_id=?", (uid_pelaksana,))
    con.execute("""insert into user_delegations
        (user_id, delegate_user_id, start_date, end_date, is_active, notes, created_at, updated_at)
        values (?,?,date('now'),date('now','+7 day'),1,'UAT',datetime('now'),datetime('now'))""",
        (uid_dir, uid_pelaksana))
    con.commit()

sid3 = buat_surat("SK/UAT/PLH", uid_dir, uid_staf)
pel = login("kabag1")
t3 = tok(pel, f"/app/surat-keluar/{sid3}")
r3 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",pel,"-c",pel,"--max-time","40",
                     "-X","POST", U+f"/app/acc/surat-keluar/{sid3}/sign",
                     "-d", f"_token={t3}&plh=1"], capture_output=True, text=True)
with db() as con:
    d = con.execute("""select signature_hash, signed_at, actual_signer_id, signed_by_plh, status
                       from surat_keluars where id=?""", (sid3,)).fetchone()
cek("Plh dapat menandatangani", bool(d[0]), f"signature={'ada' if d[0] else 'kosong'} (HTTP {r3.stdout.strip()})")
cek("tercatat sebagai Plh", bool(d[3]), f"signed_by_plh={d[3]}")
cek("pelaksana tercatat sebagai penanda tangan aktual", d[2] == uid_pelaksana, f"actual_signer={d[2]}")
cek("status jadi Selesai", d[4] == "Selesai", f"status={d[4]}")

# ============================================================ C. DELEGASI KEDALUWARSA
print("\n[C] Delegasi kedaluwarsa harus ditolak")
with db() as con:
    con.execute("update user_delegations set start_date=date('now','-30 day'), end_date=date('now','-10 day') where user_id=? and delegate_user_id=?",
                (uid_dir, uid_pelaksana))
    con.commit()

sid4 = buat_surat("SK/UAT/PLH-EXP", uid_dir, uid_staf)
pel2 = login("kabag1")
t4 = tok(pel2, f"/app/surat-keluar/{sid4}")
r4 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",pel2,"-c",pel2,"--max-time","40",
                     "-X","POST", U+f"/app/acc/surat-keluar/{sid4}/sign",
                     "-d", f"_token={t4}&plh=1"], capture_output=True, text=True)
with db() as con:
    d2 = con.execute("select signature_hash from surat_keluars where id=?", (sid4,)).fetchone()[0]
cek("delegasi kedaluwarsa DITOLAK", r4.stdout.strip() == "403" and not d2,
    f"HTTP {r4.stdout.strip()}, signature={bool(d2)}")

# ============================================================ D. VERIFIKASI QR PLH
print("\n[D] Dokumen Plh terverifikasi publik")
with db() as con:
    qr = con.execute("select qr_code from surat_keluars where id=?", (sid3,)).fetchone()[0]
h = curl([U + f"/validate/{qr}"])
cek("halaman verifikasi Plh terbuka", "valid" in h.lower())
cek("menampilkan keterangan Plh", "Plh" in h or "plh" in h)

print("\n" + "=" * 72)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok:
        print(f"  GAGAL: {n} | {d}")
print("=" * 72)
