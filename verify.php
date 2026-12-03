<?php
// Grab appropriate parameters 
$ref  = $_GET['ref'] ?? '';
$hash = $_GET['hash'] ?? '';

//redirect to the Verify page with the provided parameters
header("Location: Verify?ref=" . urlencode($ref) . "&hash=" . urlencode($hash));
exit;

?>