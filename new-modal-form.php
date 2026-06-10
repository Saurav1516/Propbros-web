<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form fields safely
    $name        = isset($_POST['name']) ? trim($_POST['name']) : '';
    $phone       = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $email       = isset($_POST['email']) ? trim($_POST['email']) : '';
    $project     = isset($_POST['project']) ? trim($_POST['project']) : "Website Enquiry";
    $enquiryType = isset($_POST['optionType']) ? trim($_POST['optionType']) : ''; // ✅ fixed here

    // Recipients (multiple allowed, comma separated)
    $to = "info@propbros.in, saurav.adlogues@gmail.com";

    // Subject
    $subject = "New Enquiry - " . $project;

    // Email body
    $message = "You have received a new enquiry:\n\n"
             . "Project: $project\n"
             . "Name: $name\n"
             . "Phone: $phone\n"
             . "Email: $email\n"
             . "Enquiry Type: $enquiryType\n";

    // Headers
    $headers  = "From: Prop Bros <info@propbros.in>\r\n";
    if (!empty($email)) {
        $headers .= "Reply-To: $email\r\n";
    }
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Use -f to set Return-Path (required for GoDaddy)
    if (mail($to, $subject, $message, $headers, "-finfo@propbros.in")) {
        header("Location: thankyou.html");
        exit();
    } else {
        header("Location: error.html");
        exit();
    }
} else {
    header("Location: error.html");
    exit();
}
?>
