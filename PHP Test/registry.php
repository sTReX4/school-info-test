<?php
    include 'database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
        Name: <br><input type="text" name="name"><br>
        Password: <br><input type="password" name="password"><br>
        <input type="submit">
    </form>
</body>
</html>
<?php
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $name = filter_input(INPUT_POST, "name", FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        

        if(empty($name) || empty($password)){
            die("Please fill in all fields");
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO registration (names, password) VALUES ('$name', '$hash')";
            mysqli_query($conn, $sql);

            echo "Record inserted successfully!";
        }

        
    }

    mysqli_close($conn);
?>