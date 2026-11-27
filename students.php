<?php
$query = !empty($_GET) ? '?' . http_build_query($_GET) : '';
header("Location: ../admin.php?page=students" . ($query ? '&' . ltrim($query, '?') : ''));
exit();
