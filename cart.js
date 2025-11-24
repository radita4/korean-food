// cart-enhancements.js
// Tambahkan script ini di cart.php sebelum </body>

// Auto-update quantity dengan debounce
let updateTimeout;
document.querySelectorAll('.quantity-input').forEach(input => {
    input.addEventListener('input', function() {
        clearTimeout(updateTimeout);
        const form = this.closest('form');
        const cartId = form.querySelector('input[name="cart_id"]').value;
        const quantity = this.value;
        const row = this.closest('.cart-item');
        
        // Show loading indicator
        row.style.opacity = '0.6';
        
        updateTimeout = setTimeout(() => {
            form.submit();
        }, 1000); // Wait 1 second after user stops typing
    });
});

// Confirm before clearing cart
document.querySelector('.clear-cart-btn')?.addEventListener('click', function(e) {
    if (!confirm('Yakin ingin mengosongkan keranjang?')) {
        e.preventDefault();
    }
});

// Live price calculation
function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.cart-item').forEach(item => {
        const price = parseFloat(item.dataset.price);
        const quantity = parseInt(item.querySelector('.quantity-input').value);
        subtotal += price * quantity;
    });
    
    const tax = subtotal * 0.1;
    const deliveryFee = subtotal >= 100000 ? 0 : 15000;
    const total = subtotal + tax + deliveryFee;
    
    // Update display (if elements exist)
    document.querySelector('.subtotal-display')?.textContent = formatRupiah(subtotal);
    document.querySelector('.tax-display')?.textContent = formatRupiah(tax);
    document.querySelector('.delivery-display')?.textContent = deliveryFee > 0 ? formatRupiah(deliveryFee) : 'GRATIS';
    document.querySelector('.total-display')?.textContent = formatRupiah(total);
}

function formatRupiah(number) {
    return 'Rp ' + number.toLocaleString('id-ID');
}

// Smooth scroll to promo section when applied
if (window.location.hash === '#promo-applied') {
    document.querySelector('.promo-section')?.scrollIntoView({ behavior: 'smooth' });
}

// Add animation when item removed
document.querySelectorAll('.btn-remove').forEach(btn => {
    btn.addEventListener('click', function(e) {
        const item = this.closest('.cart-item');
        item.style.transition = 'all 0.3s ease';
        item.style.transform = 'translateX(-100%)';
        item.style.opacity = '0';
    });
});

// Promo code input focus effect
const promoInput = document.querySelector('input[name="promo_code"]');
if (promoInput) {
    promoInput.addEventListener('focus', function() {
        this.parentElement.style.transform = 'scale(1.02)';
        this.parentElement.style.transition = 'transform 0.3s ease';
    });
    
    promoInput.addEventListener('blur', function() {
        this.parentElement.style.transform = 'scale(1)';
    });
}

// Show/hide continue shopping button based on scroll
window.addEventListener('scroll', function() {
    const continueBtn = document.querySelector('.continue-shopping');
    if (continueBtn) {
        if (window.scrollY > 300) {
            continueBtn.style.position = 'fixed';
            continueBtn.style.bottom = '20px';
            continueBtn.style.right = '20px';
            continueBtn.style.background = 'white';
            continueBtn.style.padding = '1rem';
            continueBtn.style.borderRadius = '50px';
            continueBtn.style.boxShadow = '0 5px 20px rgba(0,0,0,0.2)';
            continueBtn.style.zIndex = '999';
        } else {
            continueBtn.style.position = 'static';
            continueBtn.style.boxShadow = 'none';
        }
    }
});

// Notification for low stock items
document.querySelectorAll('.stock-warning').forEach(warning => {
    warning.style.animation = 'pulse 2s infinite';
});

// Add CSS for pulse animation
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
`;
document.head.appendChild(style);

console.log('✅ Cart enhancements loaded successfully!');