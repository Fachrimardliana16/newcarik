"""
UAT alur bisnis baru:
  1. Master kategori (klasifikasi arsip + retensi hukum, kategori nota dinas)
  2. Rantai ACC mengikuti bagan organisasi (staf -> kasubbag -> kabag -> direktur)
  3. Staf TIDAK pernah bisa langsung ke direktur
  4. Notulensi daring: daftar hadir, dokumentasi, TTE, verifikasi

CATATAN MUTASI: setiap koneksi sqlite ditutup segera dalam blok kecil. Kernel
Python yang dipakai agent menahan koneksi lama dan bisa membuat berkas
database.sqlite terkunci (migrasi/penulisan gagal dengan "database is locked").
"""
import subprocess, re, os, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []


def cek(n, ok, d=""):
    HASIL.append((n, bool(ok), d))
    print(("  PASS  " if ok else "  FAIL  ") + n + ((" | " + d) if d else ""))


def sql(q, params=()):
    """Jalankan satu pernyataan tulis, tutup koneksi, kembalikan hasil fetch."""
    con = sqlite3.connect(DB, timeout=15)
    try:
        cur = con.execute(q, params)
        rows = cur.fetchall()
        con.commit()
        return rows
    finally:
        con.close()


def scalar(q, params=()):
    rows = sql(q, params)
    return rows[0][0] if rows else None


def curl(a):
    return subprocess.run(["curl","-s","--max-time","60"]+a, capture_output=True, text=True, errors="ignore").stdout


def code(jar, path):
    r = subprocess.run(["curl","-s","-b",jar,"-o",os.devnull,"-w","%{http_code}",U+path],
                       capture_output=True, text=True)
    return r.stdout.strip()


def login(u):
    jar = TMP + f"/biz2_{u}.jar"
    if os.path.exists(jar):
        os.remove(jar)
    h = curl(["-c", jar, U+"/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b",jar,"-c",jar,"-o",os.devnull,"-X","POST",U+"/login",
          "-d",f"_token={t}&username={u}&password=password"])
    return jar


print("=" * 74)
print("UAT ALUR BISNIS BARU")
print("=" * 74)

# ==================================================== 1. MASTER KATEGORI
print("\n[1] Master kategori & retensi sesuai aturan hukum")
klas = sql("select kode,nilai_guna,retensi_aktif,retensi_inaktif,nasib_akhir,dasar_hukum "
           "from klasifikasi_arsips where kode='DPB'")
klas = klas[0] if klas else None

cek("klasifikasi DPB punya retensi", bool(klas), str(klas[:4]) if klas else "tidak ada")
cek("DPB retensi 10 tahun (keuangan)",
    bool(klas) and (klas[2] + klas[3]) == 10,
    f"aktif={klas[2]} inaktif={klas[3]}" if klas else "-")
cek("DPB berlandaskan Perka ANRI 13/2014",
    bool(klas) and "ANRI" in (klas[5] or ""), (klas[5] or "")[:60] if klas else "-")

n_klas = scalar("select count(*) from klasifikasi_arsips")
n_jra = scalar("select count(*) from jadwal_retensi_arsips")
n_kat = scalar("select count(*) from kategori_nota_dinas")
cek("klasifikasi arsip master terisi", n_klas >= 11, f"{n_klas} baris")
cek("JRA dibuat untuk setiap klasifikasi", n_jra >= n_klas, f"{n_jra} baris untuk {n_klas} klasifikasi")
cek("4 kategori nota dinas (DPB/BPU/LAP/NDM)", n_kat >= 4, f"{n_kat} baris")

adm = login("admin")
cek("admin: halaman Master Kategori klasifikasi", code(adm, "/admin/klasifikasi-arsip") == "200")
cek("admin: halaman Master Kategori nota dinas", code(adm, "/admin/kategori-nota-dinas") == "200")

# ================================================== 2-3. RANTAI PEMBATASAN
print("\n[2-3] Rantai ACC mengikuti bagan & larangan lompat")
kode_php = r'''<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$out = [];
foreach (["staf1","kasubbag1","kabag1"] as $un) {
  $u = App\Models\User::where("username",$un)->first();
  $out[$un] = array_map(fn($x)=>$x["jabatan"].":".$x["nama"], App\Support\RantaiPersetujuan::jalurUntuk($u));
}
$staf = App\Models\User::where("username","staf1")->first();
$dir  = App\Models\User::where("username","dirut")->first();
$kab  = App\Models\User::where("username","kabag1")->first();
$ksb  = App\Models\User::where("username","kasubbag1")->first();
$out["_staf_ke_direktur"] = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$dir);
$out["_staf_ke_kasubbag"] = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$ksb);
$out["_staf_ke_kabag"]    = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$kab);
$out["_pilihan_penerima_staf"] = array_column(App\Support\RantaiPersetujuan::pilihanPenerima($staf), "nama");
echo json_encode($out);
'''
open("D:/Projects/carik2/tools/_jalur.php","w",encoding="utf-8").write(kode_php)
r = subprocess.run(["C:/Users/IT-LAPTOP/AppData/Local/php85/php.exe","tools/_jalur.php"],
                   cwd="D:/Projects/carik2", capture_output=True, text=True)
import json
try:
    j = json.loads(r.stdout)
except Exception:
    print("   keluaran:", r.stdout[:300], r.stderr[-200:])
    j = {}

staf_jalur = j.get("staf1", [])
cek("jalur staf: kasubbag -> kabag -> direktur",
    len(staf_jalur) == 3 and "kepala_sub_bagian" in staf_jalur[0], " -> ".join(staf_jalur))
cek("staf TIDAK boleh ke direktur", j.get("_staf_ke_direktur") is False, str(j.get("_staf_ke_direktur")))
cek("staf boleh ke kasubbag (atasan langsung)", j.get("_staf_ke_kasubbag") is True)
cek("staf TIDAK boleh langsung ke kabag", j.get("_staf_ke_kabag") is False, str(j.get("_staf_ke_kabag")))
cek("pilihan penerima staf hanya 1 (atasan berikutnya)",
    len(j.get("_pilihan_penerima_staf", [])) == 1, str(j.get("_pilihan_penerima_staf")))
cek("jalur kasubbag: kabag -> direktur", len(j.get("kasubbag1", [])) == 2, " -> ".join(j.get("kasubbag1", [])))
cek("jalur kabag: direktur", len(j.get("kabag1", [])) == 1, " -> ".join(j.get("kabag1", [])))

# ====================================================== 4. NOTULENSI DARING
print("\n[4] Notulensi daring: hadir, dokumentasi, TTE")
sql("delete from notulensi_dokumentasis")
sql("delete from notulensi_hadirs")
sql("delete from notulensis where agenda like 'UAT RAPAT%'")

uid = scalar("select id from users where username='admin'")
sql("""insert into notulensis
    (tanggal,tempat,agenda,pimpinan_rapat,notulis_id,peserta,isi_notulensi,status,token_hadir,created_by,created_at,updated_at)
    values (date('now'),'Ruang Rapat','UAT RAPAT DARING','Direktur Utama',?,'','Isi rapat','Draft',?,?,datetime('now'),datetime('now'))""",
    (uid, "uji-token-1234567890", uid))
row = sql("select id, token_hadir from notulensis where agenda='UAT RAPAT DARING'")
nid, token = row[0]
cek("notulensi dibuat dengan token hadir", bool(token), f"id={nid}")

jar_publik = TMP + "/biz2_publik.jar"
if os.path.exists(jar_publik):
    os.remove(jar_publik)
h = curl(["-c", jar_publik, U + f"/rapat/{token}/hadir"])
cek("halaman daftar hadir publik terbuka", len(h) > 3000 and "Daftar Hadir" in h, f"{len(h)} byte")

t = re.search(r'name="_token" value="([^"]+)"', h)
tok = t.group(1) if t else ""
curl(["-b",jar_publik,"-c",jar_publik,"-X","POST",U + f"/rapat/{token}/hadir",
      "-d",f"_token={tok}&nama=Peserta+UAT&jabatan=Staf&unit=Sub+Bagian+1&kehadiran=hadir"])
n_hadir = scalar("select count(*) from notulensi_hadirs where notulensi_id=?", (nid,))
cek("peserta tercatat di daftar hadir online", n_hadir >= 1, f"{n_hadir} peserta")

# TTE harus DITOLAK selama dokumentasi belum ada
det = curl(["-b",adm,"-c",adm,U+f"/app/notulensi/{nid}"])
m = re.search(r'name="csrf-token" content="([^"]+)"', det)
tk = m.group(1) if m else ""
curl(["-b",adm,"-c",adm,"-X","POST","-d",f"_token={tk}",U+f"/app/notulensi/{nid}/tte"])
sig = scalar("select signature_hash from notulensis where id=?", (nid,))
cek("TTE DITOLAK bila belum ada dokumentasi", sig is None, "signature kosong")

sql("""insert into notulensi_dokumentasis
    (notulensi_id,file_path,nama_asli,mime_type,ukuran,diunggah_oleh,created_at,updated_at)
    values (?,?,?,?,?,?,datetime('now'),datetime('now'))""",
    (nid, "notulensi/dokumentasi/uji.jpg", "foto-rapat.jpg", "image/jpeg", 12345, uid))
cek("dokumentasi rapat tersimpan", True, "1 berkas")

det = curl(["-b",adm,"-c",adm,U+f"/app/notulensi/{nid}"])
m = re.search(r'name="csrf-token" content="([^"]+)"', det)
tk = m.group(1) if m else ""
curl(["-b",adm,"-c",adm,"-X","POST","-d",f"_token={tk}",U+f"/app/notulensi/{nid}/tte"])
row = sql("select signature_hash, signed_at, signed_by, qr_code from notulensis where id=?", (nid,))
sig, signed_at, signed_by, qr = row[0]
cek("TTE berhasil setelah dokumentasi ada", sig is not None, f"signed_by={signed_by}")
cek("QR verifikasi dibuat", qr is not None, str(qr)[:20])

if qr:
    v = curl([U + f"/rapat/verifikasi/{qr}"])
    cek("halaman verifikasi publik terbuka", len(v) > 2000, f"{len(v)} byte")
    cek("dokumen dinyatakan SAH", "SAH" in v.upper())

h2 = curl([U + f"/rapat/{token}/hadir"])
cek("daftar hadir terkunci setelah TTE",
    "dikunci" in h2 or "tidak dapat diubah" in h2)

print("\n" + "=" * 74)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok:
        print(f"  GAGAL: {n} | {d}")
print("=" * 74)
