<?php
$host = "localhost";
$dbname = "nbl_asset_management";
$username = "root";
$password = "";

// Optional: set this to your computer's LAN address before printing labels,
// e.g. http://192.168.1.25/nbl_asset_management . Leave blank to use the current host.
$asset_qr_base_url = "";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
