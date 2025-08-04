const cart = [];
document.addEventListener('DOMContentLoaded', function() {
    // Your original variable declarations
    const cartItemsEl = document.getElementById('cart-items');
    const cartTotalEl = document.getElementById('cart-total');
    const checkoutBtn = document.getElementById('checkout-btn');
    const sections = document.querySelectorAll('section');
    const navLinks = document.querySelectorAll('nav a');
    const reviewForm = document.getElementById('review-form');
    const contactForm = document.getElementById('contact-form');
    const reviewsContainer = document.getElementById('reviews-container');
    
    // Your original smooth scrolling (unchanged)
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            document.querySelector(targetId).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    
    // Your original section observer (unchanged)
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.3
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const id = entry.target.getAttribute('id');
                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === `#${id}`) {
                        link.classList.add('active');
                    }
                });
            }
        });
    }, observerOptions);

    sections.forEach(section => {
        observer.observe(section);
    });

    // ENHANCED Add to Cart Functionality (replaces your original)
    document.addEventListener('click', function(e) {
        const addToCartBtn = e.target.closest('.add-to-cart');
        
        if (addToCartBtn) {
            const name = addToCartBtn.getAttribute('data-name');
            const price = parseFloat(addToCartBtn.getAttribute('data-price'));
            const id = addToCartBtn.getAttribute('data-id') || name;
            
            if (!name || isNaN(price)) {
                console.error('Invalid product data:', {name, price});
                showFeedback(addToCartBtn, 'Invalid product', false);
                return;
            }
            
            const existingItem = cart.find(item => item.id === id || item.name === name);
            
            if (existingItem) {
                existingItem.quantity += 1;
                showFeedback(addToCartBtn, `Added another ${name}`, true);
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    quantity: 1,
                    image: addToCartBtn.getAttribute('data-image') || ''
                });
                showFeedback(addToCartBtn, `Added ${name} to cart`, true);
            }
            
            updateCart();
        }
    });

    // Your original updateCart function (unchanged but works with enhanced data)
    function updateCart() {
        cartItemsEl.innerHTML = '';
        
        if (cart.length === 0) {
            cartItemsEl.innerHTML = '<p class="empty-cart-message">Your cart is empty. Add some delicious cookies!</p>';
            cartTotalEl.textContent = 'Total: RM0.00';
            return;
        }
        
        let total = 0;
        
        cart.forEach((item, index) => {
            const itemTotal = item.price * item.quantity;
            total += itemTotal;
            
            const itemEl = document.createElement('div');
            itemEl.className = 'cart-item';
            itemEl.innerHTML = `
                <div>
                    <strong>${item.name}</strong>
                    <p>RM${item.price.toFixed(2)} each</p>
                </div>
                <div class="quantity-control">
                    <button class="quantity-btn minus" data-index="${index}">-</button>
                    <span class="quantity">${item.quantity}</span>
                    <button class="quantity-btn plus" data-index="${index}">+</button>
                    <span class="remove-item" data-index="${index}">×</span>
                </div>
                <div>RM${itemTotal.toFixed(2)}</div>
            `;
            
            cartItemsEl.appendChild(itemEl);
        });
        
        cartTotalEl.textContent = `Total: RM${total.toFixed(2)}`;
        
        // Your original quantity controls (unchanged)
        document.querySelectorAll('.quantity-btn.minus').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.getAttribute('data-index'));
                if (cart[index].quantity > 1) {
                    cart[index].quantity -= 1;
                    updateCart();
                }
            });
        });
        
        document.querySelectorAll('.quantity-btn.plus').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.getAttribute('data-index'));
                cart[index].quantity += 1;
                updateCart();
            });
        });
        
        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.getAttribute('data-index'));
                cart.splice(index, 1);
                updateCart();
            });
        });
    }
    
    // Your original checkout function (unchanged)
    checkoutBtn.addEventListener('click', async function() {
    if (cart.length === 0) {
        alert('Your cart is empty. Please add some cookies before placing an order.');
        return;
    }
    
    // Show loading state
    checkoutBtn.disabled = true;
    checkoutBtn.textContent = 'Processing...';
    
    let orderSummary = 'Your Order:\n\n';
    let total = 0;
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        orderSummary += `${item.name} x ${item.quantity} = RM${itemTotal.toFixed(2)}\n`;
    });
    
    orderSummary += `\nTotal: RM${total.toFixed(2)}`;
    
    try {
        const response = await fetch('data.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'place_order',
                items: cart,
                total: total.toFixed(2)
            })
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Server error');
        }
        
        if (data.success) {
            alert(`${orderSummary}\n\nThank you for your order! Your order ID is: ${data.order_id}`);
            cart.length = 0;
            updateCart();
        } else {
            throw new Error(data.message || 'Order failed');
        }
    } catch (error) {
        console.error('Order error:', error);
        alert(`Order failed: ${error.message}\n\nPlease try again or contact support.`);
    } finally {
        // Reset button state
        checkoutBtn.disabled = false;
        checkoutBtn.textContent = 'Place Order';
    }
});
    // New helper function for visual feedback
    function showFeedback(element, message, isSuccess) {
        const feedback = document.createElement('div');
        feedback.className = `cart-feedback ${isSuccess ? 'success' : 'error'}`;
        feedback.textContent = message;
        
        const rect = element.getBoundingClientRect();
        feedback.style.position = 'fixed';
        feedback.style.left = `${rect.left}px`;
        feedback.style.top = `${rect.top - 40}px`;
        
        document.body.appendChild(feedback);
        
        setTimeout(() => {
            feedback.style.opacity = '0';
            feedback.style.transform = 'translateY(-10px)';
            setTimeout(() => feedback.remove(), 300);
        }, 1500);
        
        element.classList.add('cart-animate');
        setTimeout(() => element.classList.remove('cart-animate'), 300);
    }

    // Your original review and contact form handlers
    // ... (keep all your existing form handling code)
});