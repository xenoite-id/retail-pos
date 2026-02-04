-- Default settings for Indonesian POS System
INSERT INTO `settings` (`key`, `value`, `description`, `type`) VALUES
('company_name', 'Toko Retail Indonesia', 'Nama perusahaan/toko', 'string'),
('company_address', 'Jakarta, Indonesia', 'Alamat perusahaan', 'string'),
('company_phone', '+62 21 1234 5678', 'Telepon perusahaan', 'string'),
('company_email', 'info@tokoretail.com', 'Email perusahaan', 'string'),
('tax_enabled', '1', 'Aktifkan PPN (1=ya, 0=tidak)', 'boolean'),
('tax_percentage', '11', 'Persentase PPN (%)', 'number'),
('currency', 'IDR', 'Mata uang', 'string'),
('currency_symbol', 'Rp', 'Simbol mata uang', 'string'),
('decimal_places', '0', 'Jumlah digit desimal untuk harga', 'number'),
('low_stock_threshold', '10', 'Batas stok minimum default', 'number'),
('receipt_header', 'Terima Kasih Atas Kunjungan Anda', 'Header struk', 'string'),
('receipt_footer', 'Barang yang sudah dibeli tidak dapat dikembalikan', 'Footer struk', 'string'),
('auto_print_receipt', '1', 'Cetak struk otomatis (1=ya, 0=tidak)', 'boolean'),
('wholesale_min_qty', '5', 'Quantity minimum untuk harga grosir', 'number'),
('payment_qris_enabled', '1', 'Aktifkan QRIS (1=ya, 0=tidak)', 'boolean'),
('payment_ovo_enabled', '1', 'Aktifkan OVO (1=ya, 0=tidak)', 'boolean'),
('payment_dana_enabled', '1', 'Aktifkan DANA (1=ya, 0=tidak)', 'boolean'),
('payment_shopeepay_enabled', '1', 'Aktifkan ShopeePay (1=ya, 0=tidak)', 'boolean'),
('payment_linkaja_enabled', '1', 'Aktifkan LinkAja (1=ya, 0=tidak)', 'boolean'),
('midtrans_server_key', '', 'Midtrans Server Key', 'string'),
('midtrans_client_key', '', 'Midtrans Client Key', 'string'),
('xendit_secret_key', '', 'Xendit Secret Key', 'string'),
('xendit_api_key', '', 'Xendit API Key', 'string');

-- Sample categories
INSERT INTO `categories` (`name`, `code`, `description`) VALUES
('Makanan', 'FD', 'Produk makanan'),
('Minuman', 'BV', 'Produk minuman'),
('Rokok', 'TB', 'Produk tembakau'),
('Obat-obatan', 'MD', 'Obat dan kesehatan'),
('Kosmetik', 'CS', 'Produk kecantikan'),
('Alat Tulis', 'ST', 'Stationery'),
('Elektronik', 'EL', 'Produk elektronik'),
('Pakaian', 'CL', 'Produk pakaian'),
('Sembako', 'SB', 'Sembilan bahan pokok'),
('Lain-lain', 'OT', 'Produk lainnya');

-- Sample warehouse
INSERT INTO `warehouses` (`name`, `code`, `address`) VALUES
('Gudang Utama', 'GU', 'Gudang Pusat - Jakarta'),
('Toko Cabang 1', 'TC1', 'Toko Cabang 1 - Jakarta Selatan'),
('Toko Cabang 2', 'TC2', 'Toko Cabang 2 - Jakarta Timur');

-- Sample user (admin - password: password123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `phone`) VALUES
('Administrator', 'admin@tokoretail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+62 812 3456 7890'),
('Kasir 1', 'kasir1@tokoretail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', '+62 812 3456 7891'),
('Gudang 1', 'gudang1@tokoretail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gudang', '+62 812 3456 7892');