<?php
class Database{

  // Database connection parameters
  private $servername = 'localhost';
  private $dbname = "u273173398_promoflow_v1"; //u273173398_Lanyards Lanyards
  private $username = "u273173398_Ian_Southworth"; //u273173398_Ian_Southworth root
  private $password = "32skiff32!CI"; //32skiff32!CI ""
  private $connection;

  // Constructor to establish a database connection
  public function __construct() {
        // Local XAMPP and isolated tests can use explicit configuration without changing hosting credentials.
        $local = strpos(__DIR__, '/Applications/XAMPP/') === 0;
        $this->servername = getenv('PROMOFLOW_DB_HOST') !== false ? getenv('PROMOFLOW_DB_HOST') : ($local ? '127.0.0.1' : $this->servername);
        $this->dbname = getenv('PROMOFLOW_DB_NAME') !== false ? getenv('PROMOFLOW_DB_NAME') : ($local ? 'Promoflow' : $this->dbname);
        $this->username = getenv('PROMOFLOW_DB_USER') !== false ? getenv('PROMOFLOW_DB_USER') : ($local ? 'root' : $this->username);
        $this->password = getenv('PROMOFLOW_DB_PASSWORD') !== false ? getenv('PROMOFLOW_DB_PASSWORD') : ($local ? '' : $this->password);
        try {
            // Create a PDO connection
            $this->connection = new PDO("mysql:host=$this->servername;dbname=$this->dbname;charset=utf8mb4", $this->username, $this->password);

            // Set PDO error mode to exception for better error handling
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            // Keep connection details out of HTTP responses; controllers return safe JSON errors.
            error_log("Database connection failed: " . $e->getMessage());
        }
    }

    // Method to get the database connection
    public function getConnection(){
        return $this->connection;
    }

    // Method to close the database connection
    public function closeConnection() {
        $this->connection = null;
    }
}
?>
