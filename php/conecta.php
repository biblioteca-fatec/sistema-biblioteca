
<?php
    $computador = "localhost";
    $usuario = "root";
    $senha = "";
    $db = "biblioteca_fatec";
    $con = mysqli_connect($computador, $usuario, $senha, $db);

    if(!$con){
        echo "Erro ao conectar ao SGBD.";
    }

