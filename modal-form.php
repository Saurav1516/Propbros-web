<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name  = htmlspecialchars(trim($_POST["name"]));
    $phone = htmlspecialchars(trim($_POST["phone"]));
    $email = isset($_POST["email"]) ? htmlspecialchars(trim($_POST["email"])) : '';

    // Basic validation
    if (empty($name) || empty($phone)) {
        header("Location: error.html");
        exit;
    }

    // If email is provided, must be Gmail
    if (!empty($email) && !preg_match('/@gmail\.com$/', $email)) {
        header("Location: error.html");
        exit;
    }

    // Prepare and send email
    $to = "saurav.adlogues@gmail.com, kanika.adlogues@gmail.com";
    $subject = "New Member Signup";
    $message = "Name: $name\nPhone: $phone\nEmail: $email";
    $headers = "From: no-reply@yourdomain.com\r\nReply-To: $email";

    if (mail($to, $subject, $message, $headers)) {
        header("Location: thankyou.html");
    } else {
        header("Location: error.html");
    }
    exit;
} else {
    header("Location: error.html");
    exit;
}
?>
