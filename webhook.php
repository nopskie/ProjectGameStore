<?php
// 1. Ambil data yang dikirim Duitku
$merchantKey = "KEY_MERCHANT_ANDA"; // HARUS SAMA DENGAN DI ATAS
$inputJSON = file_get_contents('php://input');
$data = json_decode($inputJSON, true);

// 2. Verifikasi Keamanan (SANGAT PENTING!)
// Cek apakah sinyal ini benar dari Duitku atau dari penipu
if (isset($data['merchantCode']) && isset($data['merchantOrderId']) && isset($data['signature'])) {
    
    $merchantOrderId = $data['merchantOrderId'];
    $reference = $data['reference'];
    $status = $data['status']; // "00" = Success, "01" = Failed

    // Buat ulang signature untuk perbandingan
    $signature_banding = md5($data['merchantCode'] . $data['merchantOrderId'] . $data['amount'] . $merchantKey);
    
    // Jika signature tidak cocok, hentikan!
    if ($data['signature'] != $signature_banding) {
        http_response_code(401); // Unauthorized
        die("Signature tidak valid.");
    }

    // 3. Cek Status Pembayaran
    if ($status == "00") {
        // ======================================================
        // PEMBAYARAN SUKSES! SAATNYA KIRIM ROBUX!
        // ======================================================
        
        // Ambil data pelanggan (Anda harus simpan ini di database saat
        // membuat pesanan di process-order.php, lalu ambil lagi di sini
        // berdasarkan $merchantOrderId)
        
        // (SIMULASI: Kita anggap $roblox_username dan $buyer_sku didapat dari DB)
        // $roblox_username = ... (Ambil dari DB pakai $merchantOrderId)
        // $buyer_sku = ... (Ambil dari DB pakai $merchantOrderId)

        // (Untuk contoh ini, kita hardcode saja)
        $roblox_username = "user_roblox_tes"; // Harusnya ambil dari DB
        $buyer_sku = "rbx80"; // Harusnya ambil dari DB

        // SEKARANG, MASUKKAN SEMUA KODE DIGIFLAZZ DARI CONTOH SEBELUMNYA DI SINI
        $digiflazz_username = "USERNAME_API_ANDA"; 
        $digiflazz_apiKey = "KEY_API_ANDA";
        $digiflazz_endpoint = "https://api.digiflazz.com/v1/transaction";
        
        $ref_id = "DIGI-" . $merchantOrderId; // Pakai ID order yang sama
        $sign = md5($digiflazz_username . $digiflazz_apiKey . $ref_id);

        $payload_digi = [
            'username' => $digiflazz_username,
            'buyer_sku_code' => $buyer_sku,
            'customer_no' => $roblox_username,
            'ref_id' => $ref_id,
            'sign' => $sign,
            'testing' => false
        ];
        
        // Panggil cURL ke Digiflazz... (salin-tempel kode cURL Digiflazz di sini)
        // ... (Log hasil dari Digiflazz ke file/database)

        // Setelah selesai, beri tahu Duitku bahwa Anda sudah terima
        echo "OK"; // Wajib balas "OK" agar Duitku berhenti kirim sinyal

    } else {
        // Pembayaran Gagal (status "01")
        // (Update status pesanan di database Anda menjadi GAGAL)
        echo "OK"; // Tetap balas OK
    }

} else {
    http_response_code(400); // Bad Request
    die("Data tidak lengkap.");
}
?>