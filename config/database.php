<?php

class Database
{
    private $host;
    private $port;
    private $database;
    private $username;
    private $password;
    private $connection;

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->port = getenv('DB_PORT') ?: '3306';
        $this->database = getenv('DB_NAME') ?: 'qr_restaurant';
        $this->username = getenv('DB_USER') ?: 'qr_user';
        $this->password = getenv('DB_PASSWORD') ?: '';
    }

    public function connect()
    {
        $this->connection = null;

        // Azure MySQL only accepts encrypted (TLS) connections. On Azure, DB_SSL_CA is the path
        // of the trusted certificates used to check the server. Locally it is not set.
        // Persistent connection (AB#29): the same Apache worker keeps the connection open and
        // reuses it, instead of a new TLS handshake on every request (slow on Azure).
        // PDO rolls back a transaction that is still open when a request ends, so the next
        // request never continues it. Order::create already rolls back itself on an error.
        $options = [PDO::ATTR_PERSISTENT => true];
        $sslCa = getenv('DB_SSL_CA');
        if ($sslCa) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }

        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
                $this->username,
                $this->password,
                $options
            );

            $this->connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            // Without this the error page would be sent as 200 (success),
            // so health checks and monitoring would not notice the failure
            http_response_code(500);
            die("Database connection failed.");
        }

        return $this->connection;
    }
}