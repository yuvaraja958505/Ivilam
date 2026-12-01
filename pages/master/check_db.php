<?php
include('c:/xampp/htdocs/ivilam/config/config.inc.php');
$res = mysqli_query($connection_string, "DESCRIBE chit_members");
$columns = [];
while($row = mysqli_fetch_assoc($res)) {
    $columns[] = $row['Field'];
}
echo implode(", ", $columns);
?>
