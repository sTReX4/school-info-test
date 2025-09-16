<?php
    $password = "gongaga";
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    if (password_verify("marty", $hash)) {
        echo "Password is valid!";
    } else {
        echo "Invalid password.";
    }
?>
