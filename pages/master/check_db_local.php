<?php
$conn = mysqli_connect("localhost", "root", "", "ivilam");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
$res = mysqli_query($conn, "DESCRIBE chit_members");
while($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>
