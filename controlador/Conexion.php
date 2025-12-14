<?php
class Conexion {
    public static function conectar() {
        $host = "localhost";
        $db = "marketing_automatizado";
        $user = "root"; // Cambia esto si tienes contraseña en tu XAMPP/MAMP
        $pass = "";     // Cambia esto si tienes contraseña

        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $pdo;
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
}
?>