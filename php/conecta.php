<?php
$computador = "localhost";
$usuario    = "root";
$senha      = "";
$db         = "biblioteca_fatec";
$porta      = 3308;
$con = @mysqli_connect($computador, $usuario, $senha, $db, $porta);

$con = @mysqli_connect($computador, $usuario, $senha, $db, $porta);

// Se o MySQL estiver na porta padrão 3306, tenta conectar nela também
if (!$con) {
    $con = @mysqli_connect($computador, $usuario, $senha, $db, 3306);
}
    
