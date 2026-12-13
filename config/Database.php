<?php
// Mengatur zona waktu aplikasi (WITA)
date_default_timezone_set('Asia/Makassar');

class Database {
    // Koneksi dibuat satu kali dan dipakai bersama oleh semua class
    // agar transaksi (begin/commit) dapat mencakup beberapa class sekaligus
    private static $koneksi = null;
    private $conn;

    public function __construct() {
        $this->connect();
    }

    private function connect() {
        if (self::$koneksi === null) {
            // Error mysqli dilempar sebagai exception (mysqli_sql_exception)
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

            $host = "localhost";
            $user = "root";
            $pass = "";
            $db   = "klinik_sehat_mandiri";

            try {
                self::$koneksi = new mysqli($host, $user, $pass, $db);
            } catch (mysqli_sql_exception $e) {
                die("Koneksi gagal: " . $e->getMessage());
            }
            self::$koneksi->set_charset("utf8mb4");
            self::$koneksi->query("SET time_zone = '+08:00'");
        }
        $this->conn = self::$koneksi;
    }

    public function getConnection() {
        return $this->conn;
    }

    // Membuat ID otomatis, contoh: PS001, PS002, ... PS1000
    // $panjang = jumlah digit angka di belakang prefix
    public function generateId($table, $field, $id_dpn, $panjang = 3) {
        $query = "SELECT $field FROM $table
                  WHERE $field LIKE ?
                  ORDER BY LENGTH($field) DESC, $field DESC
                  LIMIT 1
                  FOR UPDATE";
        $stmt = $this->conn->prepare($query);
        $like = $id_dpn . "%";
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        if (!$result) {
            return $id_dpn . str_pad(1, $panjang, "0", STR_PAD_LEFT);
        }
        $idTerakhir = $result[$field];
        $angka = (int) substr($idTerakhir, strlen($id_dpn));
        $angka++;
        return $id_dpn . str_pad($angka, $panjang, "0", STR_PAD_LEFT);
    }

    // Kontrol transaksi database
    public function mulaiTransaksi() {
        $this->conn->begin_transaction();
    }

    public function simpanTransaksi() {
        $this->conn->commit();
    }

    public function batalkanTransaksi() {
        $this->conn->rollback();
    }
}
?>
