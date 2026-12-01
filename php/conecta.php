<?php
    $computador = "localhost";
    $usuario = "root";
    $senha = "";
    $db = "biblioteca_fatec";
    $porta    = 3306 ;
    $con = mysqli_connect($computador, $usuario, $senha, $db, $porta);
    

    if(!$con){
        echo "Erro ao conectar ao SGBD.";
    }

