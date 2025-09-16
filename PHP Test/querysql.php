<?php
    include 'database.php';

    $uma = "Gold Ship";
    $password = "goomornin";
    $birthdate = "2009-03-06";
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO umamusumes (umas, password, birthdate) VALUES ('$uma', '$hash', '$birthdate')";
    mysqli_query($conn, $sql);

    $sql = "SELECT * FROM umamusumes";
    
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            echo "id: " . $row["id"]. " - Name: " . $row["umas"]. " - Birthdate: " . $row["birthdate"]. "<br>";
        }
    } else {
        echo "0 results";
    }

    mysqli_close($conn);
?>