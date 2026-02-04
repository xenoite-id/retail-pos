/**
 * Retail POS JavaScript
 * Indonesian Market Focus
 */

class RetailPOS {
    constructor() {
        this.cart = [];
        this.currentCustomer = null;
        this.currentWarehouse = 1;
        this.priceType = 'retail';
        this.paymentMethod = null;
        this.products = [];
        
        this.init();
    }
    
    init() {
        this.loadProducts();
        this.loadCustomers();
        this.setupEventListeners();
        this.updateDateTime();
        setInterval(() => this.updateDateTime(), 1000);
    }
    
    setupEventListeners() {
        // Product search
        document.getElementById('product-search').addEventListener('input', (e) => {
            this.searchProducts(e.target.value);
        });
        
        // Category filter
        document.getElementById('category-filter').addEventListener('change', (e) => {
            this.filterByCategory(e.target.value);
        });
        
        // Customer select
        document.getElementById('customer-select').addEventListener('change', (e) => {
            this.selectCustomer(e.target.value);
        });
        
        // Warehouse select
        document.getElementById('warehouse-select').addEventListener('change', (e) => {
            this.currentWarehouse = e.target.value;
            this.loadProducts();
        });
        
        // Price type change
        document.getElementById('price-type').addEventListener('change', (e) => {
            this.priceType = e.target.value;
            this.updateCartSummary();
        });
        
        // Cash amount input
        document.getElementById('cash-amount').addEventListener('input', (e) => {
            this.calculateChange();
        });
        
        // Barcode scan
        document.getElementById('barcode-scan').addEventListener('click', () => {
            this.scanBarcode();
        });
        
        // View toggle
        document.querySelectorAll('[data-view]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.toggleProductView(e.target.closest('button').dataset.view);
            });
        });
    }
    
    async loadProducts() {
        try {
            const response = await fetch('/api/products');
            const data = await response.json();
            this.products = data.data;
            this.renderProducts();
        } catch (error) {
            console.error('Failed to load products:', error);
            this.showNotification('Gagal memuat produk', 'error');
        }
    }
    
    async loadCustomers() {
        try {
            const response = await fetch('/api/customers');
            const data = await response.json();
            this.renderCustomers(data.data);
        } catch (error) {
            console.error('Failed to load customers:', error);
        }
    }
    
    renderProducts(products = this.products) {
        const grid = document.getElementById('product-grid');
        grid.innerHTML = '';
        
        products.forEach(product => {
            const price = this.getProductPrice(product);
            const stock = this.getProductStock(product);
            
            const productCard = document.createElement('div');
            productCard.className = 'col-6 col-md-4 col-lg-3';
            productCard.innerHTML = `
                <div class="card product-card h-100 ${stock <= 5 ? 'border-warning' : ''}" 
                     onclick="pos.addToCart(${product.id})">
                    <div class="card-body text-center">
                        <div class="product-image mb-2">
                            <img src="${product.image || '/assets/images/no-product.png'}" 
                                 class="img-fluid" style="max-height: 60px;">
                        </div>
                        <h6 class="product-name">${product.name}</h6>
                        <div class="product-price">Rp ${this.formatCurrency(price)}</div>
                        <div class="product-stock ${stock <= 5 ? 'text-warning' : 'text-muted'}">
                            Stok: ${stock}
                        </div>
                    </div>
                </div>
            `;
            grid.appendChild(productCard);
        });
    }
    
    renderCustomers(customers) {
        const select = document.getElementById('customer-select');
        select.innerHTML = '<option value="">Pelanggan Umum</option>';
        
        customers.forEach(customer => {
            const option = document.createElement('option');
            option.value = customer.id;
            option.textContent = `${customer.name} (${customer.customer_type})`;
            select.appendChild(option);
        });
    }
    
    getProductPrice(product) {
        const price = product.prices.find(p => p.type === this.priceType);
        return price ? price.price : product.retail_price || 0;
    }
    
    getProductStock(product) {
        const stock = product.stocks?.find(s => s.warehouse_id == this.currentWarehouse);
        return stock ? stock.quantity : 0;
    }
    
    async addToCart(productId) {
        try {
            const response = await fetch(`/api/products/${productId}`);
            const product = await response.json();
            
            const stock = this.getProductStock(product);
            if (stock <= 0) {
                this.showNotification('Stok tidak tersedia', 'warning');
                return;
            }
            
            const existingItem = this.cart.find(item => item.id === productId);
            
            if (existingItem) {
                if (existingItem.quantity >= stock) {
                    this.showNotification('Stok tidak mencukupi', 'warning');
                    return;
                }
                existingItem.quantity++;
            } else {
                this.cart.push({
                    id: product.id,
                    name: product.name,
                    sku: product.sku,
                    barcode: product.barcode,
                    unit: product.unit,
                    price: this.getProductPrice(product),
                    quantity: 1,
                    max_quantity: stock
                });
            }
            
            this.renderCart();
            this.updateCartSummary();
            
        } catch (error) {
            console.error('Failed to add product to cart:', error);
            this.showNotification('Gagal menambah produk ke keranjang', 'error');
        }
    }
    
    removeFromCart(productId) {
        this.cart = this.cart.filter(item => item.id !== productId);
        this.renderCart();
        this.updateCartSummary();
    }
    
    updateCartItemQuantity(productId, quantity) {
        const item = this.cart.find(item => item.id === productId);
        if (item) {
            quantity = parseInt(quantity);
            if (quantity <= 0) {
                this.removeFromCart(productId);
            } else if (quantity <= item.max_quantity) {
                item.quantity = quantity;
                this.renderCart();
                this.updateCartSummary();
            } else {
                this.showNotification('Stok tidak mencukupi', 'warning');
                document.getElementById(`quantity-${productId}`).value = item.quantity;
            }
        }
    }
    
    renderCart() {
        const cartItems = document.getElementById('cart-items');
        
        if (this.cart.length === 0) {
            cartItems.innerHTML = `
                <div class="text-center text-muted py-5">
                    <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                    <p>Keranjang kosong</p>
                </div>
            `;
            return;
        }
        
        cartItems.innerHTML = this.cart.map(item => `
            <div class="cart-item d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                <div class="flex-grow-1">
                    <div class="fw-bold">${item.name}</div>
                    <small class="text-muted">${item.sku} | Rp ${this.formatCurrency(item.price)}</small>
                </div>
                <div class="d-flex align-items-center">
                    <div class="input-group input-group-sm" style="width: 100px;">
                        <button class="btn btn-outline-secondary" onclick="pos.updateCartItemQuantity(${item.id}, ${item.quantity - 1})">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="number" class="form-control text-center" 
                               id="quantity-${item.id}" value="${item.quantity}" 
                               min="1" max="${item.max_quantity}"
                               onchange="pos.updateCartItemQuantity(${item.id}, this.value)">
                        <button class="btn btn-outline-secondary" onclick="pos.updateCartItemQuantity(${item.id}, ${item.quantity + 1})">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <button class="btn btn-sm btn-danger ms-2" onclick="pos.removeFromCart(${item.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    updateCartSummary() {
        const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const discountAmount = parseFloat(document.getElementById('discount-amount').value) || 0;
        const taxAmount = (subtotal - discountAmount) * 0.11; // 11% PPN
        const grandTotal = subtotal - discountAmount + taxAmount;
        
        document.getElementById('subtotal').textContent = `Rp ${this.formatCurrency(subtotal)}`;
        document.getElementById('tax-amount').textContent = `Rp ${this.formatCurrency(taxAmount)}`;
        document.getElementById('grand-total').textContent = `Rp ${this.formatCurrency(grandTotal)}`;
        
        this.calculateChange();
    }
    
    calculateChange() {
        const grandTotal = this.getGrandTotal();
        const cashAmount = parseFloat(document.getElementById('cash-amount').value) || 0;
        const change = Math.max(0, cashAmount - grandTotal);
        
        document.getElementById('change-amount').textContent = `Rp ${this.formatCurrency(change)}`;
    }
    
    getGrandTotal() {
        const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const discountAmount = parseFloat(document.getElementById('discount-amount').value) || 0;
        const taxAmount = (subtotal - discountAmount) * 0.11;
        return subtotal - discountAmount + taxAmount;
    }
    
    setPaymentMethod(method) {
        this.paymentMethod = method;
        
        // Show/hide cash payment section
        const cashSection = document.getElementById('cash-payment-section');
        if (method === 'cash') {
            cashSection.style.display = 'block';
            document.getElementById('cash-amount').focus();
        } else {
            cashSection.style.display = 'none';
        }
        
        // Update button states
        document.querySelectorAll('[onclick*="setPaymentMethod"]').forEach(btn => {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-primary');
        });
        
        event.target.classList.remove('btn-outline-primary');
        event.target.classList.add('btn-success');
    }
    
    async processPayment() {
        if (this.cart.length === 0) {
            this.showNotification('Keranjang kosong', 'warning');
            return;
        }
        
        if (!this.paymentMethod) {
            this.showNotification('Pilih metode pembayaran', 'warning');
            return;
        }
        
        const grandTotal = this.getGrandTotal();
        
        if (this.paymentMethod === 'cash') {
            const cashAmount = parseFloat(document.getElementById('cash-amount').value) || 0;
            if (cashAmount < grandTotal) {
                this.showNotification('Jumlah tunai tidak mencukupi', 'warning');
                return;
            }
        }
        
        try {
            const saleData = {
                customer_id: document.getElementById('customer-select').value || 1,
                warehouse_id: this.currentWarehouse,
                items: this.cart.map(item => ({
                    product_id: item.id,
                    quantity: item.quantity,
                    unit_price: item.price,
                    price_type: this.priceType
                })),
                discount_amount: parseFloat(document.getElementById('discount-amount').value) || 0,
                tax_percentage: 11,
                payment_method: this.paymentMethod,
                notes: document.getElementById('order-notes').value,
                payments: this.getPaymentData()
            };
            
            const response = await fetch('/api/sales', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(saleData)
            });
            
            if (response.ok) {
                const sale = await response.json();
                this.showNotification('Pembayaran berhasil!', 'success');
                this.printReceipt(sale);
                this.clearCart();
            } else {
                const error = await response.json();
                this.showNotification(error.error || 'Pembayaran gagal', 'error');
            }
            
        } catch (error) {
            console.error('Payment processing failed:', error);
            this.showNotification('Pembayaran gagal', 'error');
        }
    }
    
    getPaymentData() {
        const grandTotal = this.getGrandTotal();
        
        if (this.paymentMethod === 'cash') {
            const cashAmount = parseFloat(document.getElementById('cash-amount').value) || 0;
            return [{
                payment_method: 'cash',
                amount: cashAmount,
                change_amount: cashAmount - grandTotal
            }];
        }
        
        return [{
            payment_method: this.paymentMethod,
            amount: grandTotal
        }];
    }
    
    async printReceipt(sale) {
        try {
            const response = await fetch(`/api/sales/${sale.id}/receipt`);
            const receipt = await response.json();
            
            // Create receipt HTML
            const receiptHtml = this.generateReceiptHtml(receipt);
            
            // Open print dialog
            const printWindow = window.open('', '_blank');
            printWindow.document.write(receiptHtml);
            printWindow.document.close();
            printWindow.print();
            
        } catch (error) {
            console.error('Failed to print receipt:', error);
        }
    }
    
    generateReceiptHtml(receipt) {
        return `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Struk Pembayaran</title>
                <style>
                    body { font-family: monospace; width: 58mm; margin: 0; padding: 10px; }
                    .text-center { text-align: center; }
                    .text-right { text-align: right; }
                    .border-top { border-top: 1px dashed #000; margin-top: 10px; padding-top: 10px; }
                    .border-bottom { border-bottom: 1px dashed #000; margin-bottom: 10px; padding-bottom: 10px; }
                </style>
            </head>
            <body>
                <div class="text-center">
                    <h3>${receipt.company.name}</h3>
                    <p>${receipt.company.address}</p>
                    <p>${receipt.company.phone}</p>
                </div>
                
                <div class="border-bottom">
                    <p><strong>No: ${receipt.transaction.invoice_number}</strong></p>
                    <p>Tanggal: ${receipt.transaction.date}</p>
                    <p>Kasir: ${receipt.transaction.cashier}</p>
                </div>
                
                <table style="width: 100%;">
                    ${receipt.items.map(item => `
                        <tr>
                            <td>${item.name}</td>
                            <td class="text-right">${item.quantity}</td>
                            <td class="text-right">${this.formatCurrency(item.unit_price)}</td>
                            <td class="text-right">${this.formatCurrency(item.subtotal)}</td>
                        </tr>
                    `).join('')}
                </table>
                
                <div class="border-top">
                    <div class="d-flex justify-content-between">
                        <span>Subtotal:</span>
                        <span>${this.formatCurrency(receipt.summary.subtotal)}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Diskon:</span>
                        <span>${this.formatCurrency(receipt.summary.discount)}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>PPN 11%:</span>
                        <span>${this.formatCurrency(receipt.summary.tax)}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <strong>Total:</strong>
                        <strong>${this.formatCurrency(receipt.summary.total)}</strong>
                    </div>
                </div>
                
                <div class="border-top">
                    ${receipt.payments.map(payment => `
                        <div class="d-flex justify-content-between">
                            <span>${payment.method}:</span>
                            <span>${this.formatCurrency(payment.amount)}</span>
                        </div>
                    `).join('')}
                    <div class="d-flex justify-content-between">
                        <span>Kembalian:</span>
                        <span>${this.formatCurrency(receipt.summary.change)}</span>
                    </div>
                </div>
                
                <div class="text-center border-top">
                    <p>${receipt.footer}</p>
                    <p>Terima Kasih</p>
                </div>
            </body>
            </html>
        `;
    }
    
    clearCart() {
        this.cart = [];
        this.renderCart();
        this.updateCartSummary();
        document.getElementById('discount-amount').value = '';
        document.getElementById('cash-amount').value = '';
        document.getElementById('order-notes').value = '';
        this.paymentMethod = null;
        
        // Reset payment buttons
        document.querySelectorAll('[onclick*="setPaymentMethod"]').forEach(btn => {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-primary');
        });
    }
    
    async searchProducts(query) {
        if (!query) {
            this.renderProducts();
            return;
        }
        
        try {
            const response = await fetch(`/api/products/search?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            this.renderProducts(data.results);
        } catch (error) {
            console.error('Search failed:', error);
        }
    }
    
    async filterByCategory(categoryId) {
        if (!categoryId) {
            this.renderProducts();
            return;
        }
        
        const filtered = this.products.filter(p => p.category_id == categoryId);
        this.renderProducts(filtered);
    }
    
    async scanBarcode() {
        // Simulate barcode scanning
        const barcode = prompt('Scan barcode atau masukkan secara manual:');
        if (!barcode) return;
        
        try {
            const response = await fetch(`/api/products/barcode/${barcode}`);
            if (response.ok) {
                const product = await response.json();
                this.addToCart(product.id);
            } else {
                this.showNotification('Produk tidak ditemukan', 'warning');
            }
        } catch (error) {
            console.error('Barcode lookup failed:', error);
            this.showNotification('Gagal mencari produk', 'error');
        }
    }
    
    selectCustomer(customerId) {
        this.currentCustomer = customerId;
    }
    
    toggleProductView(view) {
        document.querySelectorAll('[data-view]').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-view="${view}"]`).classList.add('active');
        
        // Implement view toggle logic
        console.log('Switching to view:', view);
    }
    
    updateDateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        
        const dateTimeString = now.toLocaleDateString('id-ID', options);
        document.getElementById('current-date').textContent = dateTimeString;
    }
    
    formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID').format(amount);
    }
    
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 3000);
    }
    
    holdTransaction() {
        // Implement hold transaction logic
        this.showNotification('Transaksi ditahan', 'info');
    }
}

// Initialize POS when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.pos = new RetailPOS();
});

// Global functions for inline event handlers
function clearCart() {
    if (confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
        window.pos.clearCart();
    }
}

function filterByCategory(categoryId) {
    window.pos.filterByCategory(categoryId);
}

function setPaymentMethod(method) {
    window.pos.setPaymentMethod(method);
}

function processPayment() {
    window.pos.processPayment();
}
?>