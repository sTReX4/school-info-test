<?php
    include 'database.php';

    $uma = "Haru Urara";
    $password = "ryegrass";
    $birthdate = "1996-02-27";
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO umamusumes (umas, password, birthdate) VALUES ('$uma', '$hash', '$birthdate')";

    mysqli_query($conn, $sql);

    if(mysqli_query($conn, $sql)) {
        echo "Record inserted successfully!";
    } else {
        echo "Error: " . mysqli_error($conn);
    }

    mysqli_close($conn);
?>