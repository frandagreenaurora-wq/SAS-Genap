<?php
session_start();
if (!isset($_SESSION['riwayat'])) {
    $_SESSION['riwayat'] = [];
}

class User {
    public $nama;
    public $poinMember = 0;

    public function __construct($nama) {
        $this->nama = $nama;
    }

    public function hitungPoin($totalBayar) {
        $this->poinMember = floor($totalBayar / 10000);
        return $this->poinMember;
    }
}

class Menu {
    public $namaMenu;
    public $hargaDasar;

    public function __construct($namaMenu, $hargaDasar) {
        $this->namaMenu = $namaMenu;
        $this->hargaDasar = $hargaDasar;
    }
}

class Kopi extends Menu {
    public $ukuran;

    public function __construct($namaMenu, $hargaDasar, $ukuran) {
        parent::__construct($namaMenu, $hargaDasar);
        $this->ukuran = $ukuran;
    }

    public function getHargaAsli() {
        if ($this->ukuran == 'Small') {
            return $this->hargaDasar - 2000;
        } elseif ($this->ukuran == 'Big') {
            return $this->hargaDasar + 5000;
        }
        return $this->hargaDasar;
    }
}

class NonKopi extends Menu {
    public $rasa;

    public function __construct($namaMenu, $hargaDasar, $rasa) {
        parent::__construct($namaMenu, $hargaDasar);
        $this->rasa = $rasa;
    }

    public function getHargaAsli() {
        return $this->hargaDasar;
    }
}

class Voucher {
    public $kodeVoucher;
    public $diskon = 1500;

    public function __construct($kodeVoucher) {
        $this->kodeVoucher = strtoupper(trim($kodeVoucher));
    }

    public function gunakanVoucher() {
        if (!empty($this->kodeVoucher)) {
            return $this->diskon;
        }
        return 0;
    }
}

class Pesanan {
    public $daftarMenu; 
    public $totalHarga;
    public $voucher;

    public function tambahPesanan($menuObj) {
        $this->daftarMenu = $menuObj;
    }

    public function hitungTotal($voucherObj) {
        $hargaAwal = $this->daftarMenu->getHargaAsli();
        $potongan = $voucherObj->gunakanVoucher();
        
        $this->totalHarga = $hargaAwal - $potongan;
        if ($this->totalHarga < 0) $this->totalHarga = 0; 

        return [
            'harga_awal' => $hargaAwal,
            'total_bayar' => $this->totalHarga,
            'potongan' => $potongan
        ];
    }
}



$showSummary = false;
$summary = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order'])) {
    $namaCust = isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : 'Customer';
    $tipeMinuman = $_POST['type'];
    $pilihanMenu = $_POST['menu'];
    $ukuranCup = $_POST['cup'];
    $kodeVoucher = $_POST['voucher'];

    $hargaDasar = 0;
    if ($pilihanMenu == 'Americano') {
        $hargaDasar = 15000;
    } elseif ($pilihanMenu == 'Latte') {
        $hargaDasar = 18000;
    } elseif ($pilihanMenu == 'Matcha') {
        $hargaDasar = 20000;
    }elseif ($pilihanMenu == 'Chocolate') $hargaDasar = 22000;

    if ($tipeMinuman == 'Kopi') {
        $menuDipilih = new Kopi($pilihanMenu, $hargaDasar, $ukuranCup);
    } else {
        $menuDipilih = new NonKopi($pilihanMenu, $hargaDasar, 'Original');
    }

    $user = new User($namaCust);
    $voucher = new Voucher($kodeVoucher);
    $pesanan = new Pesanan();
    
    $pesanan->tambahPesanan($menuDipilih);
    $perhitungan = $pesanan->hitungTotal($voucher);
    $poinDidapat = $user->hitungPoin($perhitungan['total_bayar']);

    $summary = [
        'nama' => $user->nama,
        'menu' => $menuDipilih->namaMenu . " (" . ($tipeMinuman == 'Kopi' ? $ukuranCup : 'Standard') . ")",
        'harga_awal' => $perhitungan['harga_awal'],
        'voucher' => $perhitungan['potongan'] > 0 ? $voucher->kodeVoucher . " (-Rp 1.500)" : "-",
        'total_bayar' => $perhitungan['total_bayar'],
        'poin' => $poinDidapat
    ];
    $showSummary = true;

    $_SESSION['riwayat'][] = [
        'nama_pesanan' => $summary['menu'],
        'harga_akhir' => $perhitungan['total_bayar']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee System UI</title>
    <style>
    *{
        margin:0;
        padding:0;
        box-sizing:border-box;
        font-family:Arial, sans-serif;
    }

    body{
        background:#f4f4f4;
        padding:20px;
    }

    .container{
        max-width:800px;
        margin:auto;
        background:white;
        padding:20px;
        border-radius:10px;
        box-shadow:0 2px 8px rgba(0,0,0,0.1);
    }

    h2, h3{
        text-align:center;
        margin-bottom:15px;
        color:#333;
    }

    .form-group{
        margin-bottom:15px;
    }

    label{
        display:block;
        margin-bottom:5px;
        font-weight:bold;
    }

    input,
    select{
        width:100%;
        padding:10px;
        border:1px solid #ccc;
        border-radius:5px;
    }

    button{
        width:100%;
        padding:12px;
        border:none;
        border-radius:5px;
        cursor:pointer;
        font-weight:bold;
    }

    button[name="order"]{
        background:#6f4e37;
        color:white;
    }

    button[name="order"]:hover{
        background:#5a3f2d;
    }

    .summary-box,
    .history-box{
        margin-top:20px;
        padding:15px;
        border:1px solid #ddd;
        border-radius:8px;
        background:#fafafa;
    }

    table{
        width:100%;
        border-collapse:collapse;
        margin-top:10px;
    }

    table td,
    table th{
        border:1px solid #ddd;
        padding:10px;
    }

    table th{
        background:#6f4e37;
        color:white;
    }

    .history-table tr:nth-child(even){
        background:#f9f9f9;
    }

    .btn-bronze{
        margin-top:10px;
        background:#cd7f32;
        color:white;
    }

    .btn-danger{
        margin-top:10px;
        background:#e74c3c;
        color:white;
    }

    .btn-danger:hover{
        background:#c0392b;
    }

    .menu-kopi, .menu-nonkopi {
        display: none;
        margin-top: 15px;
    }

    #tipe-kopi:checked ~ .menu-kopi {
        display: block;
    }

    #tipe-nonkopi:checked ~ .menu-nonkopi {
        display: block;
    }
</style>
</head>
<body>

<div class="container">
    <h2>KopiNesia</h2>
    
    <form action="" method="POST">
        <div class="form-group">
            <label for="nama">Nama Customer</label>
            <input type="text" id="nama" name="nama" placeholder="Masukkan nama Anda" required>
        </div>

        
        <div class="form-group">
            <label for="type">Tipe Minuman</label>
            <select id="type" name="type" required onchange="updateMenu()">
                <option value="">Pilih Tipe</option>
                <option value="Kopi">Kopi</option>
                <option value="NonKopi">Non Kopi</option>
            </select>
        </div>

        <div class="form-group">
            <label for="menu">Menu Minuman</label>
            <select id="menu" name="menu" required>
                <option value="">Pilih Menu</option>
                <option value="Americano">Americano (Rp 15.000)</option>
                <option value="Latte">Latte (Rp 18.000)</option>
                <option value="Matcha">Matcha (Rp 20.000)</option>
                <option value="Chocolate">Chocolate (Rp 22.000)</option>
            </select>
        </div>

        <script>
        const dataMenu = {
            "Kopi": [
                { value: "Americano", text: "Americano (Rp 15.000)" },
                { value: "Latte", text: "Latte (Rp 18.000)" }
            ],
            "NonKopi": [
                { value: "Matcha", text: "Matcha (Rp 20.000)" },
                { value: "Chocolate", text: "Chocolate (Rp 22.000)" }
            ]
        };

        function updateMenu() {
            const tipeSelect = document.getElementById("type");
            const menuSelect = document.getElementById("menu");
            const tipeTerpilih = tipeSelect.value;

            menuSelect.innerHTML = '<option value="">Pilih Menu</option>';

            if (tipeTerpilih && dataMenu[tipeTerpilih]) {
                dataMenu[tipeTerpilih].forEach(item => {
                    const option = document.createElement("option");
                    option.value = item.value;
                    option.textContent = item.text;
                    menuSelect.appendChild(option);
                });
            }
        }
        </script>

        <div class="form-group">
            <label for="cup">Ukuran Cup</label>
            <select id="cup" name="cup">
                <option value="Reguler">Reguler (Normal)</option>
                <option value="Small">Small (-Rp 2.000)</option>
                <option value="Big">Big (+Rp 5.000)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="voucher">Gunakan Voucher</label>
            <input type="text" id="voucher" name="voucher" placeholder="optional">
        </div>

        <button type="submit" name="order">ORDER NOW</button>
    </form>

    <?php if ($showSummary): ?>
        <div class="summary-box">
            <h3>📋 Order Summary</h3>
           <table>
    <tr><td>Nama Customer</td><td>: <?= $summary['nama']; ?></td></tr>
    <tr><td>Menu</td><td>: <?= $summary['menu']; ?></td></tr>
    <tr><td>Harga Awal</td><td>: Rp <?= number_format($summary['harga_awal'], 0, ',', '.'); ?></td></tr>
    <tr><td>Voucher</td><td>: <?= $summary['voucher']; ?></td></tr>
    <tr><td>Total Bayar</td><td>: Rp <?= number_format($summary['total_bayar'], 0, ',', '.'); ?></td></tr>
    <tr><td>Poin</td><td>: +<?= $summary['poin']; ?> Poin</td></tr>
</table>
            <button class="btn-bronze">BRONZE MEMBER</button>
        </div>
    <?php endif; ?>

    <div class="history-box">
        <h3>Riwayat Transaksi</h3>
        <?php if (!empty($_SESSION['riwayat'])): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Nama Pesanan</th>
                        <th>Harga Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($_SESSION['riwayat']) as $row): ?>
                        <tr>
                            <td><?= $row['nama_pesanan']; ?></td>
                            <td>Rp <?= number_format($row['harga_akhir'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form action="" method="POST">
                <button type="submit" name="clear_history" class="btn-danger">Hapus Riwayat</button>
            </form>
        <?php else: ?>
            <p style="text-align: center; color: #7f8c8d; font-style: italic;">Belum ada riwayat transaksi.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>