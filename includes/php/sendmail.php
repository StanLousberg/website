<?php

$name = $_POST["name"];
$email = $_POST["email"];
$text = $_POST["text"];

if(isset($_POST["submit_button"])){
    // your code
} else {
  header("Location: ../../../index.php");
}

?>
