<?php
class Database {
    private $host = "127.0.1.16";
    private $db_name = "beauty_salon";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8", 
                                  $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            die("Ошибка подключения: " . $exception->getMessage());
        }
        return $this->conn;
    }
}

$database = new Database();
$db = $database->getConnection();
?>