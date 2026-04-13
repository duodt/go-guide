<?php $Rand = bin2hex(openssl_random_pseudo_bytes(10)); 

header("Location: routeMap.php?R=$Rand");

exit;
