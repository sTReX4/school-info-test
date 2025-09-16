<?php
    $db_server = "localhost:3307";
    $db_user = "root";
    $db_pass = "APassword";
    $db_name = "registry";
    $conn = "";

    try{
    $conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);
    } catch (mysqli_sql_exception) {
        die("Connection failed: " . mysqli_connect_error());
    }

    if($conn){
        echo "Connected successfully <br>";
    }
    
?>