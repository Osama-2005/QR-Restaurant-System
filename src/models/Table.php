<?php
/*
 * Table.php
 * Reads the restaurant tables from the database.
 * Used by US-01 (View Menu): finds the table of a scanned QR code and lists all tables.
 */
class Table
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Find the table that owns this QR token, or return null if the token is unknown
    public function findByToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, table_number, qr_token FROM restaurant_tables WHERE qr_token = ?'
        );
        $stmt->execute([$token]);
        $table = $stmt->fetch(PDO::FETCH_ASSOC);

        // fetch() returns false when there is no row
        return $table ?: null;
    }

    // All tables, used to print their QR codes
    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, table_number, qr_token FROM restaurant_tables ORDER BY table_number'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
