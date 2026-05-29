<?php
// Payment Gateway Configuration
define('PAYMENT_GATEWAY', 'razorpay'); // options: razorpay, stripe, paypal, simulated

// Razorpay Keys (Replace with actual keys from Razorpay Dashboard)
define('RAZORPAY_KEY_ID', 'rzp_test_placeholder_id');
define('RAZORPAY_KEY_SECRET', 'placeholder_secret');

// Currency Configuration
define('PAYMENT_CURRENCY', 'INR');

// Simulation Mode (Set to true to skip actual gateway API calls for testing)
define('PAYMENT_SIMULATION', true);

/**
 * Generate a unique transaction ID
 */
function generateTransactionID() {
    return 'TXN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
}
