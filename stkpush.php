<?php
/**
 * =====================================================
 * FILE: stkpush.php
 * PURPOSE: M-PESA PayBill STK Push WITH Account Number
 * TRANSACTION TYPE: CustomerPayBillOnline
 * =====================================================
 */

require_once 'access_token.php';

$message = '';

// -------- SANDBOX DEFAULTS --------
$shortcode = '174379'; // Sandbox PayBill
$passkey   = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
$callback  = 'https://mpay.greenlixtechnologies.co.ke/callback.php';

/* ====================================
   HANDLE FORM SUBMISSION
==================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone         = trim($_POST['phone'] ?? '');
    $amount        = (int) ($_POST['amount'] ?? 0);
    $accountNumber = trim($_POST['account_number'] ?? '');

    if ($amount <= 0 || empty($phone) || empty($accountNumber)) {
        $message = '<div class="alert error">All fields are required.</div>';
    } else {

        // Normalize phone number
        if ($phone[0] === '0') {
            $phone = '254' . substr($phone, 1);
        }
        if ($phone[0] === '+') {
            $phone = substr($phone, 1);
        }

        $token = getAccessToken();

        if (!$token) {
            $message = '<div class="alert error">Authentication failed.</div>';
        } else {

            $timestamp = date('YmdHis');
            $password  = base64_encode($shortcode . $passkey . $timestamp);

            // -------- STK PUSH PAYLOAD --------
            $payload = [
                "BusinessShortCode" => $shortcode,
                "Password"         => $password,
                "Timestamp"        => $timestamp,
                "TransactionType"  => "CustomerPayBillOnline",
                "Amount"           => $amount,
                "PartyA"           => $phone,
                "PartyB"           => $shortcode,
                "PhoneNumber"      => $phone,
                "CallBackURL"      => $callback,
                "AccountReference" => $accountNumber, // 👈 ACCOUNT NUMBER
                "TransactionDesc"  => "Payment for Account {$accountNumber}"
            ];

            $curl = curl_init('https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload)
            ]);

            $response = curl_exec($curl);
            curl_close($curl);

            $result = json_decode($response, true);

            if (isset($result['ResponseCode']) && $result['ResponseCode'] === '0') {
                $message = '<div class="alert success">
                    Payment request sent successfully.<br>
                    Please check your phone and enter your M-PESA PIN.
                </div>';
            } else {
                $message = '<div class="alert error">
                    Failed to send STK Push request.
                </div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PayBill STK Push</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    font-family:Segoe UI, sans-serif;
    background:#f3f4f6;
    display:flex;
    align-items:center;
    justify-content:center;
    min-height:100vh;
}
.card{
    background:#fff;
    padding:25px;
    width:100%;
    max-width:420px;
    border-radius:12px;
    box-shadow:0 10px 30px rgba(0,0,0,.15);
}
h3{text-align:center;margin-bottom:20px;}
input{
    width:100%;
    padding:10px;
    margin-bottom:15px;
    border-radius:8px;
    border:1px solid #ccc;
}
button{
    width:100%;
    padding:12px;
    background:#16a34a;
    color:#fff;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
}
.alert{
    margin-top:15px;
    padding:12px;
    border-radius:8px;
    text-align:center;
}
.alert.success{background:#ecfdf5;color:#065f46;}
.alert.error{background:#fef2f2;color:#7f1d1d;}
</style>
</head>

<body>

<div class="card">
    <h3>M-PESA PayBill Payment</h3>

    <form method="POST">
        <input type="text" name="phone" placeholder="Phone Number (07XXXXXXXX)" required>
        <input type="number" name="amount" placeholder="Amount (KES)" min="1" required>
        <input type="text" name="account_number" placeholder="Account Number" required>

        <button type="submit">Pay Now</button>
    </form>

    <?= $message ?>
</div>

</body>
</html>
