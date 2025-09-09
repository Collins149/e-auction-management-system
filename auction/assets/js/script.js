// Countdown timers
function updateCountdowns() {
    document.querySelectorAll('.countdown').forEach(element => {
        const endTime = new Date(element.getAttribute('data-end-time')).getTime();
        const now = new Date().getTime();
        const distance = endTime - now;

        if (distance < 0) {
            element.innerHTML = "Auction ended";
            return;
        }

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        let countdownText = '';
        if (days > 0) countdownText += `${days}d `;
        if (hours > 0 || days > 0) countdownText += `${hours}h `;
        countdownText += `${minutes}m ${seconds}s`;

        element.innerHTML = countdownText;
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCountdowns();
    setInterval(updateCountdowns, 1000);

    // Bid form validation
    document.querySelectorAll('.bid-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const bidInput = form.querySelector('input[name="bid_amount"]');
            const minBid = parseFloat(bidInput.min);
            const currentBid = parseFloat(bidInput.value);

            if (currentBid <= minBid) {
                e.preventDefault();
                alert('Your bid must be higher than the current price');
                bidInput.focus();
            }
        });
    });

    // Image preview for auction creation
    const imageInput = document.getElementById('image');
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.getElementById('image-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'image-preview';
                        preview.innerHTML = '<img src="" alt="Preview" style="max-width: 300px; margin-top: 10px;">';
                        imageInput.parentNode.appendChild(preview);
                    }
                    preview.querySelector('img').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
    }
});
// Payment Processing Module for Auction Site
(function() {
    // Load payment SDKs dynamically
    function loadPaymentSDKs() {
        // Only load if payment modal exists on page
        if ($('#paymentModal').length === 0) return;
        
        // Load Stripe
        const stripeScript = document.createElement('script');
        stripeScript.src = 'https://js.stripe.com/v3/';
        stripeScript.onload = initStripe;
        document.head.appendChild(stripeScript);
        
        // Load PayPal
        const paypalScript = document.createElement('script');
        paypalScript.src = 'https://www.paypal.com/sdk/js?client-id=YOUR_PAYPAL_CLIENT_ID&currency=USD';
        paypalScript.onload = initPayPal;
        document.head.appendChild(paypalScript);
    }
    

    /*
    // Stripe initialization
    let stripe, cardElement;
    function initStripe() {
        stripe = Stripe('YOUR_STRIPE_PUBLIC_KEY');
        const elements = stripe.elements();
        cardElement = elements.create('card');
        cardElement.mount('#card-element');
    }
    
    // PayPal initialization
    function initPayPal() {
        paypal.Buttons({
            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        amount: {
                            value: $('#paymentAmount').text().replace('$', '')
                        }
                    }]
                });
            },
            onApprove: function(data, actions) {
                return actions.order.capture().then(function(details) {
                    processPayment('paypal', data.orderID);
                });
            }
        }).render('#paypal-button-container');
    }
    
    // Payment processing function
    function processPayment(method, transactionId) {
        $.post('../process_payment.php', {
            bid_id: $('#paymentModal').data('bid-id'),
            payment_method: method,
            transaction_id: transactionId
        }, function(response) {
            if (response.success) {
                $('#paymentModal').modal('hide');
                location.reload();
            } else {
                alert('Payment failed: ' + response.message);
            }
        }, 'json');
    }
    */




// Initialize Stripe
const stripe = Stripe('pk_test_your_stripe_key_here'); // Replace with your key

// Set up Stripe Elements
const elements = stripe.elements();
const cardElement = elements.create('card', {
    style: {
        base: {
            fontSize: '16px',
            color: '#32325d',
        }
    }
});
cardElement.mount('#card-element');

// Handle card errors
cardElement.addEventListener('change', ({error}) => {
    const errorElement = document.getElementById('card-errors');
    if (error) {
        errorElement.textContent = error.message;
        errorElement.classList.remove('d-none');
    } else {
        errorElement.textContent = '';
        errorElement.classList.add('d-none');
    }
});

// Initialize PayPal
paypal.Buttons({
    style: {
        shape: 'pill',
        color: 'blue'
    },
    createOrder: function(data, actions) {
        return actions.order.create({
            purchase_units: [{
                amount: {
                    value: document.getElementById('paymentAmount').textContent.replace('$', '')
                }
            }]
        });
    },
    onApprove: function(data, actions) {
        return actions.order.capture().then(function(details) {
            processPayment('paypal', data.orderID);
        });
    }
}).render('#paypal-button-container');

// Handle Stripe payment
document.getElementById('stripePayButton').addEventListener('click', function() {
    stripe.confirmCardPayment(
        'pi_your_payment_intent_here', { // Replace with server-generated Payment Intent
            payment_method: {
                card: cardElement,
                billing_details: {
                    name: document.getElementById('paymentProductName').textContent
                }
            }
        }
    ).then(function(result) {
        if (result.error) {
            document.getElementById('card-errors').textContent = result.error.message;
        } else {
            processPayment('stripe', result.paymentIntent.id);
        }
    });
});

// Process payment function
function processPayment(method, transactionId) {
    const bidId = document.getElementById('paymentModal').dataset.bidId;
    
    fetch('../process_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            bid_id: bidId,
            method: method,
            transaction_id: transactionId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal and refresh
            bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
            location.reload();
        } else {
            alert('Payment failed: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Payment processing failed');
    });
}

// Initialize payment modal
document.querySelectorAll('.pay-now-btn').forEach(button => {
    button.addEventListener('click', function() {
        const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
        document.getElementById('paymentModal').dataset.bidId = this.dataset.bidId;
        document.getElementById('paymentProductName').textContent = this.dataset.product;
        document.getElementById('paymentAmount').textContent = '$' + parseFloat(this.dataset.amount).toFixed(2);
        modal.show();
    });
});




// Initialize Stripe and PayPal when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Stripe with your public key
    const stripe = Stripe('<?= STRIPE_PUBLIC_KEY ?>');
    const elements = stripe.elements();
    const cardElement = elements.create('card');
    cardElement.mount('#card-element');
    
    // Initialize PayPal
    paypal.Buttons({
        createOrder: function(data, actions) {
            const bidId = document.getElementById('bidIdInput').value;
            const amount = document.querySelector('#paymentAmount').textContent.replace('$', '');
            
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: amount
                    }
                }]
            });
        },
        onApprove: function(data, actions) {
            return actions.order.capture().then(function(details) {
                completePayment('paypal', data.orderID);
            });
        }
    }).render('#paypal-button-container');
    
    // Handle payment method tab switching
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function(event) {
            if (event.target.getAttribute('href') === '#stripeTab') {
                document.getElementById('stripePayButton').style.display = 'block';
            } else {
                document.getElementById('stripePayButton').style.display = 'none';
            }
        });
    });
    
    // Handle Pay Now button clicks
    document.querySelectorAll('.pay-now-btn').forEach(button => {
        button.addEventListener('click', function() {
            const bidId = this.getAttribute('data-bid-id');
            const amount = this.getAttribute('data-amount');
            const productName = this.getAttribute('data-product');
            
            // Set modal content
            document.getElementById('paymentProductName').textContent = productName;
            document.getElementById('paymentAmount').textContent = '$' + parseFloat(amount).toFixed(2);
            document.getElementById('bidIdInput').value = bidId;
            
            // Show modal
            const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
            paymentModal.show();
        });
    });
    
    // Handle Stripe payment submission
    document.getElementById('stripePayButton').addEventListener('click', function() {
        const bidId = document.getElementById('bidIdInput').value;
        const amount = document.querySelector('#paymentAmount').textContent.replace('$', '');
        
        stripe.createPaymentMethod({
            type: 'card',
            card: cardElement,
        }).then(function(result) {
            if (result.error) {
                document.getElementById('card-errors').textContent = result.error.message;
                document.getElementById('card-errors').classList.remove('d-none');
            } else {
                processStripePayment(bidId, amount, result.paymentMethod.id);
            }
        });
    });
});

function processStripePayment(bidId, amount, paymentMethodId) {
    fetch('../includes/process_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            bid_id: bidId,
            amount: amount,
            payment_method: paymentMethodId,
            payment_type: 'stripe'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Payment failed: ' + data.message);
        }
    });
}

function completePayment(paymentType, transactionId) {
    const bidId = document.getElementById('bidIdInput').value;
    const amount = document.querySelector('#paymentAmount').textContent.replace('$', '');
    
    fetch('../includes/process_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            bid_id: bidId,
            amount: amount,
            transaction_id: transactionId,
            payment_type: paymentType
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Payment failed: ' + data.message);
        }
    });
}



 
// Initialize PayPal Button
paypal.Buttons({
    style: {
        shape: 'rect',
        color: 'gold'
    },
    createOrder: function(data, actions) {
        return actions.order.create({
            purchase_units: [{
                amount: {
                    value: document.querySelector('.pay-now-btn').dataset.amount
                }
            }]
        });
    },
    onApprove: function(data, actions) {
        return actions.order.capture().then(function(details) {
            // Send data to your server
            fetch('process_paypal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    paymentID: data.orderID,
                    payerID: data.payerID,
                    bid_id: document.querySelector('.pay-now-btn').dataset.bidId
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    window.location.reload();
                } else {
                    alert("Payment failed: " + (result.error || 'Unknown error'));
                }
            });
        });
    }
}).render('#paypal-button-container');







    // Initialize when DOM is ready
    $(document).ready(function() {
        // Only initialize if payment elements exist
        if ($('.pay-now-btn').length > 0) {
            loadPaymentSDKs();
            
            // Payment modal setup
            $('.pay-now-btn').click(function() {
                const bidId = $(this).data('bid-id');
                const amount = $(this).data('amount');
                const product = $(this).data('product');
                
                $('#paymentProductName').text(product);
                $('#paymentAmount').text('$' + amount.toFixed(2));
                $('#paymentModal').modal('show');
                $('#paymentModal').data('bid-id', bidId);
            });
            
            // Payment method toggle
            $('#paymentMethod').change(function() {
                $('.payment-method').hide();
                $('#' + $(this).val() + '-payment').show();
            });
            
            // Confirm payment handler
            $('#confirmPayment').click(function() {
                const method = $('#paymentMethod').val();
                const bidId = $('#paymentModal').data('bid-id');
                
                if (method === 'stripe' && stripe) {
                    stripe.confirmCardPayment('YOUR_STRIPE_PAYMENT_INTENT_CLIENT_SECRET', {
                        payment_method: {
                            card: cardElement
                        }
                    }).then(function(result) {
                        if (result.error) {
                            $('#card-errors').text(result.error.message);
                        } else {
                            processPayment('stripe', result.paymentIntent.id);
                        }
                    });
                }
            });
        }
    });
})();



