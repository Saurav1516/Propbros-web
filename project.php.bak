<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $name = htmlspecialchars($_POST["name"]);
  $email = htmlspecialchars($_POST["email"]);
  $redirectTo = $_POST["redirect_to"];

  $to = "saurav.adlogues@gmail.com";
  $subject = "New Project Lead";
  $message = "Name: $name\nEmail: $email";
  $headers = "From: no-reply@yourdomain.com";

  if (mail($to, $subject, $message, $headers)) {
    header("Location: " . $redirectTo);
    exit();
  } else {
    echo "Something went wrong. Please try again.";
  }
}
?>
