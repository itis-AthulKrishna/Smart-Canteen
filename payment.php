<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: index.html");
    exit;
}

$total = isset($_GET['total']) ? floatval($_GET['total']) : 0.00;
if ($total <= 0) { header("location: cart.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SmartCanteen - Unified Payment Portal</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; display: flex; justify-content: center; }
.pay-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 450px; text-align: center; }
.tab-btn { padding: 10px 20px; background: #e9ecef; border: none; cursor: pointer; font-weight: bold; width: 48%; border-radius: 4px; }
.tab-btn.active { background: #0056b3; color: white; }
.payment-method { display: none; margin-top: 20px; text-align: left; }
.payment-method.active { display: block; }
.qr-mock { width: 180px; height: 180px; background: #ddd; margin: 15px auto; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 4px solid #333; }
.input-group { margin-bottom: 15px; }
.input-group label { display: block; margin-bottom: 5px; font-size: 14px; }
.input-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.submit-btn { background: #28a745; color: white; border: none; width: 100%; padding: 12px; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: bold; }
.submit-btn:hover { background: #218838; }
</style>
</head>
<body>
<div class="pay-container">
<h2>SmartCanteen Checkout</h2>
<h3 style="color: #28a745;">Amount Payable: ₹<?php echo number_format($total, 2); ?></h3>

<div>
<button class="tab-btn active" onclick="switchTab('upi')">BHIM UPI</button>
<button class="tab-btn" onclick="switchTab('card')">Debit/Credit Card</button>
</div>

<div id="upi-panel" class="payment-method active">
<div style="text-align:center;">
<p style="font-size:14px; color:#555;">Scan QR code using any UPI App (GPay, PhonePe, Paytm)</p>
<div class="qr-mock">
<div style="padding:10px;">UPI QR MOCK<br><span style="font-size:11px;color:#0056b3;">₹<?php echo number_format($total,2); ?></span></div>
</div>
<p style="font-weight:bold; font-size:13px; color:#6c757d;">UPI ID: smartcanteen@upibank</p>
</div>
<form action="cart_actions.php?action=process_payment" method="POST">
<div class="input-group">
<label>Or Enter your UPI ID for Collect Request</label>
<input type="text" name="upi_id" placeholder="netid@upi" required>
</div>
<button type="submit" class="submit-btn">Verify & Pay ₹<?php echo number_format($total, 2); ?></button>
</form>
</div>

<div id="card-panel" class="payment-method">
<form action="cart_actions.php?action=process_payment" method="POST">
<div class="input-group">
<label>Cardholder Name</label>
<input type="text" placeholder="Name">
</div>
<div class="input-group">
<label>Card Number</label>
<input type="text" placeholder="XXXX XXXX XXXX XXXX">
</div>
<div class="row" style="display: flex; gap: 10px;">
<div class="input-group" style="flex: 2;">
<label>Expiration Date</label>
<input type="text" placeholder="MM/YY" required>
</div>
<div class="input-group" style="flex: 1;">
<label>CVV</label>
<input type="password" placeholder="***" required pattern="[0-9]{3}">
</div>
</div>
<button type="submit" class="submit-btn">Authorize Card Payment</button>
</form>
</div>
<a href="cart.php" style="display:block; margin-top:15px; color:#dc3545; text-decoration:none; font-size:14px;">Cancel</a>
</div>

<script>
function switchTab(type) {
    document.querySelectorAll('.payment-method').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    if(type === 'upi') {
        document.getElementById('upi-panel').classList.add('active');
        event.target.classList.add('active');
    } else {
        document.getElementById('card-panel').classList.add('active');
        event.target.classList.add('active');
    }
}
</script>
</body>
</html>
