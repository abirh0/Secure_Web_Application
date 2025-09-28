<?php
// Block direct browser access
if (basename(__FILE__) == basename($_SERVER["SCRIPT_FILENAME"])) {
    header("Location: ../../login.php");
    exit();
}

require_once '/var/secure/config.php';

class AccessLogModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die("Database connection failed: " . $this->conn->connect_error);
        }
    }

    public function fetchLogs($filter_ip = '') {
        $sql = "SELECT * FROM access_logs";
        if (!empty($filter_ip)) {
            $sql .= " WHERE ip_address = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $filter_ip);
        } else {
            $stmt = $this->conn->prepare($sql);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }

        $stmt->close();
        return $logs;
    }
}
