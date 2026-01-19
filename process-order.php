<?php
header('Content-Type: application/json');

// ======================================================
// KONFIGURASI PAYMENT GATEWAY (DUITKU)
// Ganti ini dengan data akun DuitKU Anda
// ======================================================
$merchantCode = "KODE_MERCHANT_ANDA"; // Didapat dari Duitku
$merchantKey = "KEY_MERCHANT_ANDA"; // Didapat dari Duitku
$duitku_endpoint = "https_//sandbox.duitku.com/webapi/api/merchant/v2/inquiry"; // URL Sandbox/Testing
// $duitku_endpoint = "https_//passport.duitku.com/webapi/api/merchant/v2/inquiry"; // URL Produksi

// 1. Baca data JSON dari frontend
$inputJSON = file_get_contents('php://input');
$data = json_decode($inputJSON, true);

if ($data === null) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
    exit;
}

// 2. Data dari frontend
$roblox_username = $data['username'];
$email = $data['email'];
$nominal_frontend = $data['nominal']; // "80 Robux"

// ======================================================
// PENTING: TENTUKAN HARGA DI BACKEND, BUKAN FRONTEND!
// Ini untuk keamanan, agar harga tidak bisa dimanipulasi
// ======================================================
$price_mapping = [
    "80 Robux" => 16000,
    "400 Robux" => 79000,
    "800 Robux" => 159000,
    // ... lengkapi sisanya
];

if (!isset($price_mapping[$nominal_frontend])) {
    echo json_encode(['status' => 'error', 'message' => 'Nominal produk tidak valid.']);
    exit;
}

$paymentAmount = $price_mapping[$nominal_frontend];
$productDetails = "Top Up $nominal_frontend untuk $roblox_username";

// 3. Buat data untuk Duitku
$merchantOrderId = "ROBUX-" . time() . rand(100,999); // ID Unik pesanan Anda
$signature = md5($merchantCode . $merchantOrderId . $paymentAmount . $merchantKey);

// URL PENTING: Ke mana Duitku harus kirim sinyal "LUNAS"?
// Ini harus bisa diakses online, localhost tidak bisa.
$callbackUrl = "http://website-anda.com/webhook.php";
$returnUrl = "http://website-anda.com/terima-kasih.html"; // Halaman setelah bayar

$payload = [
    'merchantCode' => $merchantCode,
    'paymentAmount' => $paymentAmount,
    'merchantOrderId' => $merchantOrderId,
    'productDetails' => $productDetails,
    'customerVaName' => $roblox_username,
    'email' => $email,
    'callbackUrl' => $callbackUrl,
    'returnUrl' => $returnUrl,
    'signature' => $signature,
    'expiryPeriod' => 60 // Waktu bayar dalam menit
];

// 4. Panggil API Duitku pakai cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $duitku_endpoint);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$api_response = curl_exec($ch);
curl_close($ch);

$response_data = json_decode($api_response, true);

// 5. Kirim balasan ke Frontend
if (isset($response_data['paymentUrl'])) {
    // SUKSES! Kirim link bayar ke script.js
    echo json_encode([
        'status' => 'success',
        'paymentUrl' => $response_data['paymentUrl'] // Ini link QRIS/OVO/dll
    ]);
} else {
    // Gagal membuat tagihan
    echo json_encode([
        'status' => 'error',
        'message' => $response_data['message'] ?? 'Gagal menghubungi Duitku'
    ]);
}
?>