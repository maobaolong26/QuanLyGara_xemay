<?php

class Database
{
    // // private $host = 'localhost';
    // // private $dbname = 'qlgara_db';
    // // private $username = 'root';
    // // private $password = '';
    

    // public function connect()
    // {
    //     try {
    //         $conn = new PDO(
    //             "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
    //             $this->username,
    //             $this->password,
    //             [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    //              PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    //              PDO::ATTR_EMULATE_PREPARES => false]
    //         );
    //         return $conn;
    //     } catch (PDOException $e) {
    //         error_log('Database connection failed: ' . $e->getMessage());
    //         http_response_code(500);
    //         die('Không thể kết nối cơ sở dữ liệu. Hãy kiểm tra MySQL đang chạy và database qlgara_db đã được tạo.');
    //     }
    // }
     private $host = 'sql204.infinityfree.com';
    private $dbname = 'if0_43433752_Gara_db';
    private $username = 'if0_43433752';
    private $password = 'Maolong2604';

    public function connect()
    {
        try {
            $conn = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            return $conn;
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình database.');
        }
    }
}
