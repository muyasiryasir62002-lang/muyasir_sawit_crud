<?php
// Muyasir Sawit — satu halaman, satu tabel.
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli('localhost', 'root', '', 'muyasir_sawit_crud');
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Jalankan MySQL di XAMPP dan impor database.sql.');
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function angka($value)
{
    return number_format((float) $value, 2, ',', '.');
}
function rupiah($value)
{
    return 'Rp ' . angka($value);
}
function tanggalValid($value)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value))
        return false;
    $parts = explode('-', $value);
    return (int) $parts[0] >= 1000 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}
function desimalValid($value)
{
    return preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $value) === 1;
}
function postText($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}
function kembali($message)
{
    $_SESSION['flash'] = $message;
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf']))
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$error = '';
$id = 0;
$data = [
    'nama_pemilik' => '',
    'nama_kebun' => '',
    'kode_blok' => '',
    'tanggal_panen' => date('Y-m-d'),
    'jumlah_tbs_kg' => '',
    'tanggal_jual' => '',
    'pembeli' => '',
    'berat_kg' => '',
    'harga_per_kg' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postText('action');
    $id = (int) postText('id');
    if (!hash_equals($csrf, postText('csrf'))) {
        http_response_code(400);
        $error = 'Permintaan tidak valid. Muat ulang halaman.';
        $id = 0;
    } elseif ($action === 'delete') {
        try {
            $stmt = $conn->prepare('DELETE FROM data_sawit WHERE id_sawit = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            kembali($stmt->affected_rows ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.');
        } catch (mysqli_sql_exception $e) {
            $error = 'Data gagal dihapus.';
            $id = 0;
        }
    } elseif ($action === 'save') {
        foreach ($data as $key => $value)
            $data[$key] = postText($key);
        $pemilik = $data['nama_pemilik'];
        $kebun = $data['nama_kebun'];
        $blok = $data['kode_blok'];
        $panen = $data['tanggal_panen'];
        $tbs = $data['jumlah_tbs_kg'];
        $jual = $data['tanggal_jual'];
        $pembeli = $data['pembeli'];
        $berat = $data['berat_kg'] === '' ? '0' : $data['berat_kg'];
        $harga = $data['harga_per_kg'] === '' ? '0' : $data['harga_per_kg'];
        $adaPenjualan = $jual !== '' || $pembeli !== '' || (float) $berat != 0 || (float) $harga != 0;

        if ($pemilik === '' || $kebun === '' || $blok === '') {
            $error = 'Nama pemilik, nama kebun, dan kode blok wajib diisi.';
        } elseif (strlen($pemilik) > 100 || strlen($kebun) > 100 || strlen($blok) > 30 || strlen($pembeli) > 100) {
            $error = 'Nama atau kode terlalu panjang.';
        } elseif (!tanggalValid($panen) || !desimalValid($tbs) || (float) $tbs <= 0) {
            $error = 'Masukkan tanggal panen yang valid dan berat panen lebih dari 0.';
        } elseif (!desimalValid($berat) || !desimalValid($harga)) {
            $error = 'Berat dan harga harus berupa angka positif atau nol, maksimal dua desimal.';
        } elseif ($adaPenjualan && (!tanggalValid($jual) || $jual < $panen || $pembeli === '' || (float) $berat <= 0 || (float) $harga <= 0)) {
            $error = 'Lengkapi semua data penjualan. Tanggal jual tidak boleh sebelum tanggal panen.';
        } elseif ((float) $berat > (float) $tbs) {
            $error = 'Berat yang dijual tidak boleh melebihi berat panen.';
        } else {
            $jual = $adaPenjualan ? $jual : null;
            $pembeli = $adaPenjualan ? $pembeli : null;
            try {
                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE data_sawit SET nama_pemilik=?, nama_kebun=?, kode_blok=?, tanggal_panen=?, jumlah_tbs_kg=?, tanggal_jual=?, pembeli=?, berat_kg=?, harga_per_kg=? WHERE id_sawit=?');
                    $stmt->bind_param('sssssssssi', $pemilik, $kebun, $blok, $panen, $tbs, $jual, $pembeli, $berat, $harga, $id);
                    $stmt->execute();
                    kembali('Perubahan data diproses.');
                } else {
                    $stmt = $conn->prepare('INSERT INTO data_sawit (nama_pemilik,nama_kebun,kode_blok,tanggal_panen,jumlah_tbs_kg,tanggal_jual,pembeli,berat_kg,harga_per_kg) VALUES (?,?,?,?,?,?,?,?,?)');
                    $stmt->bind_param('sssssssss', $pemilik, $kebun, $blok, $panen, $tbs, $jual, $pembeli, $berat, $harga);
                    $stmt->execute();
                    kembali('Data berhasil ditambahkan.');
                }
            } catch (mysqli_sql_exception $e) {
                $error = 'Data gagal disimpan. Periksa kembali isian.';
            }
        }
    } else {
        $error = 'Aksi tidak dikenal.';
        $id = 0;
    }
} elseif (isset($_GET['edit'])) {
    $edit = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($edit !== false) {
        $stmt = $conn->prepare('SELECT * FROM data_sawit WHERE id_sawit=?');
        $stmt->bind_param('i', $edit);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $id = (int) $row['id_sawit'];
            foreach ($data as $key => $value)
                $data[$key] = $row[$key] ?? '';
            if (!$row['tanggal_jual']) {
                $data['berat_kg'] = '';
                $data['harga_per_kg'] = '';
            }
        } else
            $error = 'Data tidak ditemukan.';
    } else
        $error = 'ID data tidak valid.';
}

// Baca seluruh data dari satu tabel. Total penjualan dihitung, bukan disimpan.
$rows = $conn->query('SELECT *, berat_kg * harga_per_kg AS total_penjualan FROM data_sawit ORDER BY id_sawit DESC')->fetch_all(MYSQLI_ASSOC);
$totalPanen = array_sum(array_column($rows, 'jumlah_tbs_kg'));
$totalJual = array_sum(array_column($rows, 'total_penjualan'));
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Muyasir Sawit | Data Panen & Penjualan</title>
    <style>
        :root {
            --green: #24543b;
            --dark: #18382a;
            --muted: #66766d;
            --line: #dfe6de;
            --bg: #f3f5f0;
            --surface: #fff
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: var(--bg);
            font: 15px/1.5 Arial, sans-serif;
            color: #25382e
        }

        header {
            background: var(--dark);
            color: white;
            padding: 19px 0
        }

        .wrap {
            max-width: 1260px;
            width: calc(100% - 40px);
            margin: auto
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .mark {
            background: #dcebd4;
            color: var(--dark);
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            font-size: 24px
        }

        .brand strong {
            display: block;
            font-size: 22px;
            letter-spacing: -.6px;
            line-height: 1.2
        }

        .brand small {
            color: #c5d6ca
        }

        main {
            padding: 30px 0 45px
        }

        h1,
        h2,
        h3,
        p {
            margin: 0
        }

        h1 {
            font-size: 28px;
            line-height: 1.2;
            letter-spacing: -.6px
        }

        h2 {
            font-size: 20px;
            line-height: 1.3
        }

        h3 {
            font-size: 15px
        }

        .heading {
            margin-bottom: 22px
        }

        .muted {
            color: var(--muted)
        }

        .heading p {
            margin-top: 7px
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 20px
        }

        .stat,
        .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 13px
        }

        .stat {
            padding: 18px 20px
        }

        .stat small {
            display: block;
            font-size: 13px;
            color: var(--muted)
        }

        .stat strong {
            display: block;
            color: var(--green);
            font-size: 24px;
            margin-top: 7px;
            overflow-wrap: anywhere
        }

        .panel {
            padding: 22px;
            margin-bottom: 20px
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 17px
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px 18px
        }

        .field label {
            display: block;
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 6px
        }

        input {
            width: 100%;
            min-width: 0;
            padding: 11px 12px;
            border: 1px solid #cbd8cf;
            border-radius: 8px;
            background: #fff;
            color: #26392e;
            font: inherit;
            min-height: 43px
        }

        input:focus-visible,
        a:focus-visible,
        button:focus-visible {
            outline: 3px solid #a7c89e;
            outline-offset: 2px
        }

        .sales {
            border-top: 1px solid var(--line);
            margin-top: 20px;
            padding-top: 18px
        }

        .sales p {
            font-size: 13px;
            margin: 4px 0 13px
        }

        .form-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px
        }

        button,
        .btn {
            font: inherit;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid transparent;
            cursor: pointer;
            padding: 10px 15px;
            border-radius: 8px;
            line-height: 1.25
        }

        .primary {
            background: var(--green);
            color: white
        }

        .primary:hover {
            background: var(--dark)
        }

        .secondary {
            background: white;
            color: #405c49;
            border-color: #cad6cd
        }

        .secondary:hover {
            background: #eef4ed
        }

        .delete {
            background: #fff0ed;
            color: #a2392b;
            border-color: #f3d7d1
        }

        .delete:hover {
            background: #fce3de
        }

        .small {
            padding: 7px 10px;
            font-size: 13px
        }

        .alert {
            padding: 12px 16px;
            border: 1px solid #bad6b8;
            background: #e9f4e7;
            color: #25552b;
            border-radius: 8px;
            margin: 0 0 16px
        }

        .alert.err {
            background: #fff0ed;
            color: #a2392b;
            border-color: #f3d7d1
        }

        .table-scroll {
            overflow-x: auto;
            max-width: 100%
        }

        table {
            border-collapse: collapse;
            width: 100%;
            min-width: 1090px;
            text-align: left;
            font-size: 13px
        }

        th {
            font-weight: 600;
            color: #4a5c50;
            background: #eff4ed;
            white-space: nowrap
        }

        th,
        td {
            padding: 13px 11px;
            border-bottom: 1px solid #e5ebe4;
            vertical-align: top
        }

        tbody tr:hover {
            background: #f8faf6
        }

        .num {
            text-align: right;
            white-space: nowrap
        }

        .actions {
            display: flex;
            gap: 6px;
            white-space: nowrap
        }

        .actions form {
            margin: 0
        }

        .nowrap {
            white-space: nowrap
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: var(--muted)
        }

        .record-name {
            font-weight: bold
        }

        .record-sub {
            color: var(--muted);
            display: block;
            margin-top: 4px
        }

        footer {
            font-size: 12px;
            color: var(--muted);
            text-align: center;
            margin-top: 22px
        }

        @media(max-width:760px) {
            .wrap {
                width: calc(100% - 28px)
            }

            main {
                padding-top: 23px
            }

            .stats {
                gap: 9px;
                grid-template-columns: 1fr 1fr
            }

            .stat:last-child {
                grid-column: 1/-1
            }

            .stat {
                padding: 13px
            }

            .stat strong {
                font-size: 19px
            }

            .panel {
                padding: 16px
            }

            .form-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px
            }

            .heading h1 {
                font-size: 24px
            }
        }

        @media(max-width:430px) {
            .form-grid {
                grid-template-columns: 1fr
            }

            .panel-head {
                align-items: flex-start
            }

            .stat strong {
                font-size: 17px
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="wrap brand">
            <div class="mark" aria-hidden="true">🌴</div>
            <div><strong>Muyasir Sawit</strong><small>Sistem Informasi Perkebunan Kelapa Sawit</small></div>
        </div>
    </header>
    <main class="wrap">
        <div class="heading">
            <h1>Data Panen &amp; Penjualan</h1>
            <p class="muted">Catat hasil panen TBS dan penjualannya dalam satu halaman.</p>
        </div>
        <?php if ($message): ?>
            <div role="status" class="alert"><?= h($message) ?></div><?php endif; ?>
        <?php if ($error): ?>
            <div role="alert" class="alert err"><?= h($error) ?></div><?php endif; ?>
        <div class="stats">
            <div class="stat"><small>Total catatan</small><strong><?= count($rows) ?> data</strong></div>
            <div class="stat"><small>Total hasil panen</small><strong><?= angka($totalPanen) ?> kg</strong></div>
            <div class="stat"><small>Total penjualan</small><strong><?= rupiah($totalJual) ?></strong></div>
        </div>
        <section class="panel" id="form-data">
            <div class="panel-head">
                <h2><?= $id > 0 ? 'Edit Data Sawit' : 'Tambah Data Sawit' ?></h2><?php if ($id > 0): ?><a
                        class="btn secondary small" href="index.php#form-data">Batal</a><?php endif; ?>
            </div>
            <form method="post" action="index.php#form-data">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= h($id) ?>">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <div class="form-grid">
                    <div class="field"><label for="nama_pemilik">Nama pemilik</label><input id="nama_pemilik"
                            name="nama_pemilik" type="text" maxlength="100" required placeholder="Nama lengkap"
                            value="<?= h($data['nama_pemilik']) ?>"></div>
                    <div class="field"><label for="nama_kebun">Nama kebun</label><input id="nama_kebun"
                            name="nama_kebun" type="text" maxlength="100" required placeholder="Contoh: Kebun Makmur"
                            value="<?= h($data['nama_kebun']) ?>"></div>
                    <div class="field"><label for="kode_blok">Kode blok</label><input id="kode_blok" name="kode_blok"
                            type="text" maxlength="30" required placeholder="Contoh: A-01"
                            value="<?= h($data['kode_blok']) ?>"></div>
                    <div class="field"><label for="tanggal_panen">Tanggal panen</label><input id="tanggal_panen"
                            name="tanggal_panen" type="date" required value="<?= h($data['tanggal_panen']) ?>"></div>
                    <div class="field"><label for="jumlah_tbs_kg">Berat panen TBS (kg)</label><input id="jumlah_tbs_kg"
                            name="jumlah_tbs_kg" min="0.01" max="9999999999.99" step="0.01" type="number" required
                            placeholder="0" value="<?= h($data['jumlah_tbs_kg']) ?>"></div>
                </div>
                <div class="sales">
                    <h3>Data Penjualan</h3>
                    <p class="muted">Kosongkan semua isian bagian ini jika hasil panen belum dijual.</p>
                    <div class="form-grid">
                        <div class="field"><label for="tanggal_jual">Tanggal jual</label><input id="tanggal_jual"
                                name="tanggal_jual" type="date" value="<?= h($data['tanggal_jual']) ?>"></div>
                        <div class="field"><label for="pembeli">Pembeli / PKS</label><input id="pembeli" name="pembeli"
                                type="text" maxlength="100" placeholder="Nama pembeli"
                                value="<?= h($data['pembeli']) ?>"></div>
                        <div class="field"><label for="berat_kg">Berat dijual (kg)</label><input id="berat_kg"
                                name="berat_kg" min="0" max="9999999999.99" step="0.01" type="number" placeholder="0"
                                value="<?= h($data['berat_kg']) ?>"></div>
                        <div class="field"><label for="harga_per_kg">Harga per kg (Rp)</label><input id="harga_per_kg"
                                name="harga_per_kg" min="0" max="9999999999.99" step="0.01" type="number"
                                placeholder="0" value="<?= h($data['harga_per_kg']) ?>"></div>
                    </div>
                </div>
                <div class="form-actions"><button class="primary"
                        type="submit"><?= $id > 0 ? 'Simpan Perubahan' : '+ Tambah Data' ?></button><a
                        class="btn secondary"
                        href="index.php#form-data"><?= $id > 0 ? 'Batal Edit' : 'Kosongkan Form' ?></a></div>
            </form>
        </section>
        <section class="panel">
            <div class="panel-head">
                <h2>Daftar Data Sawit</h2><small class="muted"><?= count($rows) ?> catatan</small>
            </div>
            <div class="table-scroll" tabindex="0" aria-label="Daftar data, dapat digeser ke samping">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pemilik &amp; kebun</th>
                            <th>Blok</th>
                            <th>Tanggal panen</th>
                            <th class="num">Panen (kg)</th>
                            <th>Penjualan</th>
                            <th class="num">Dijual (kg)</th>
                            <th class="num">Harga/kg</th>
                            <th class="num">Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><span class="record-name"><?= h($row['nama_pemilik']) ?></span><span
                                        class="record-sub"><?= h($row['nama_kebun']) ?></span></td>
                                <td><?= h($row['kode_blok']) ?></td>
                                <td class="nowrap"><?= h($row['tanggal_panen']) ?></td>
                                <td class="num"><?= angka($row['jumlah_tbs_kg']) ?></td>
                                <td><?php if ($row['tanggal_jual']): ?><?= h($row['pembeli']) ?><span
                                            class="record-sub"><?= h($row['tanggal_jual']) ?></span><?php else: ?><span
                                            class="muted">Belum dijual</span><?php endif; ?></td>
                                <td class="num"><?= angka($row['berat_kg']) ?></td>
                                <td class="num"><?= rupiah($row['harga_per_kg']) ?></td>
                                <td class="num"><strong><?= rupiah($row['total_penjualan']) ?></strong></td>
                                <td>
                                    <div class="actions"><a class="btn secondary small"
                                            href="index.php?edit=<?= h($row['id_sawit']) ?>#form-data">Edit</a>
                                        <form action="index.php" method="post"
                                            onsubmit="return confirm('Yakin ingin menghapus catatan ini?')">
                                            <input type="hidden" name="action" value="delete"><input type="hidden" name="id"
                                                value="<?= h($row['id_sawit']) ?>"><input type="hidden" name="csrf"
                                                value="<?= h($csrf) ?>">
                                            <button class="delete small" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($rows) === 0): ?>
                            <tr>
                                <td colspan="10" class="empty">Belum ada data. Tambahkan data melalui form di atas.</td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <footer>Muyasir Sawit &middot; Proyek Final Pemrograman Web 2</footer>
    </main>
</body>

</html>