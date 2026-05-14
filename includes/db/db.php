<?php

$servername = "localhost:3306";
$dBUsername = "root";
$dBPassword = "Wijlre1945!";
$dBName = "main";

$conn = new PDO("mysql:host=$servername;dbname=$dBName", $dBUsername, $dBPassword);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
