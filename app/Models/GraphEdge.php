<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class GraphEdge
{
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT e.*, f.name AS from_name, t.name AS to_name
             FROM graph_edges e
             JOIN locations f ON f.id = e.from_location_id
             JOIN locations t ON t.id = e.to_location_id
             ORDER BY e.id'
        )->fetchAll();
    }

    /** Jalur yang kedua titiknya bukan data demonstrasi. */
    public static function operational(): array
    {
        return Database::connection()->query(
            'SELECT e.*, f.name AS from_name, t.name AS to_name
             FROM graph_edges e
             JOIN locations f ON f.id = e.from_location_id
             JOIN locations t ON t.id = e.to_location_id
             WHERE f.is_demo = 0 AND t.is_demo = 0
             ORDER BY e.id'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM graph_edges WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function create(int $from, int $to, float $distance, int $minutes): bool
    {
        if ($from === $to) {
            return false;
        }
        $pdo = Database::connection();
        $sql = Database::isPgsql()
            ? 'INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
               VALUES (:from, :to, :distance, :minutes)
               ON CONFLICT (from_location_id, to_location_id)
               DO UPDATE SET distance_km = EXCLUDED.distance_km, travel_minutes = EXCLUDED.travel_minutes'
            : 'INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
               VALUES (:from, :to, :distance, :minutes)
               ON DUPLICATE KEY UPDATE distance_km = VALUES(distance_km), travel_minutes = VALUES(travel_minutes)';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':from' => $from,
            ':to' => $to,
            ':distance' => $distance,
            ':minutes' => $minutes,
        ]);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM graph_edges WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function count(): int
    {
        return (int) Database::connection()->query(
            'SELECT COUNT(*) FROM graph_edges e
             JOIN locations f ON f.id = e.from_location_id
             JOIN locations t ON t.id = e.to_location_id
             WHERE f.is_demo = 0 AND t.is_demo = 0'
        )->fetchColumn();
    }
}
