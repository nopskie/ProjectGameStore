// Fungsi untuk menangani klik pada grid
function handleSelection(gridId) {
    const grid = document.getElementById(gridId);
    if (!grid) return; // Pastikan grid ada
    
    const items = grid.getElementsByClassName('selection-item');
    
    for (let item of items) {
        item.addEventListener('click', function() {
            // Hapus 'selected' dari semua item di grid ini
            for (let otherItem of items) {
                otherItem.classList.remove('selected');
            }
            // Tambahkan 'selected' ke item yang diklik
            this.classList.add('selected');
        });
    }
}

// Terapkan fungsi ke grid nominal
handleSelection('nominal-grid');

// --- Perhatian ---
// Kita terapkan juga ke 'payment-grid' agar UI-nya tetap bisa diklik,
// TAPI datanya tidak akan kita pakai, karena Duitku yang akan
// menampilkan pilihan pembayarannya.
handleSelection('payment-grid');


// Menangani klik tombol Beli (Menggunakan fetch)
const btnBuy = document.getElementById('btn-buy');

if (btnBuy) {
    btnBuy.addEventListener('click', function() {
        
        // 1. Ambil semua data dari form
        const username = document.getElementById('username').value;
        const email = document.getElementById('email').value;
        const selectedNominalEl = document.querySelector('#nominal-grid .selected');

        // 2. Validasi sederhana
        if (!username) {
            alert('Harap isi Username Roblox Anda!');
            return;
        }
        if (!selectedNominalEl) {
            alert('Harap pilih nominal!');
            return;
        }
        if (!email) {
            alert('Harap isi email Anda!');
            return;
        }

        // 3. Kumpulkan data untuk dikirim ke backend
        // Kita HANYA kirim apa yang dibutuhkan backend untuk
        // menentukan harga dan produk.
        const orderData = {
            username: username,
            email: email,
            nominal: selectedNominalEl.getAttribute('data-nominal')
            // Harga tidak dikirim dari sini, tapi ditentukan di backend
        };

        // 4. Beri tahu user & nonaktifkan tombol (mencegah klik ganda)
        btnBuy.disabled = true;
        btnBuy.textContent = 'Memproses...';

        // 5. Kirim data ke Backend (process-order.php)
        fetch('process-order.php', {
            method: 'POST', 
            headers: {
                'Content-Type': 'application/json' 
            },
            body: JSON.stringify(orderData) // Ubah data JS jadi string JSON
        })
        .then(response => response.json()) // Ambil balasan dari server
        .then(data => {
            // 6. Tangani balasan dari server (process-order.php)
            if (data.status === 'success' && data.paymentUrl) {
                // SUKSES! Arahkan ke halaman pembayaran
                alert('Anda akan diarahkan ke halaman pembayaran...');
                window.location.href = data.paymentUrl;
            } else {
                // Gagal membuat tagihan
                alert('Gagal membuat tagihan: ' + (data.message || 'Error tidak diketahui'));
                // Aktifkan lagi tombolnya
                btnBuy.disabled = false;
                btnBuy.textContent = 'Beli Sekarang';
            }
        })
        .catch(error => {
            // Gagal terhubung ke server
            console.error('Error:', error);
            alert('Tidak dapat terhubung ke server.');
            // Aktifkan lagi tombolnya
            btnBuy.disabled = false;
            btnBuy.textContent = 'Beli Sekarang';
        });
    });
}