<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DataStructures\Graph;
use App\Models\Location;

final class GraphPathService
{
    public static function build(bool $operationalOnly = false): Graph
    {
        $graph = new Graph();
        foreach ($operationalOnly ? Location::operational() : Location::all() as $location) {
            $graph->addNode((int) $location['id']);
        }
        $edgeSql = $operationalOnly
            ? 'SELECT e.from_location_id, e.to_location_id, e.distance_km, e.travel_minutes
               FROM graph_edges e
               JOIN locations f ON f.id = e.from_location_id
               JOIN locations t ON t.id = e.to_location_id
               WHERE f.is_demo = 0 AND t.is_demo = 0'
            : 'SELECT from_location_id, to_location_id, distance_km, travel_minutes FROM graph_edges';
        $edges = Database::connection()->query($edgeSql)->fetchAll();
        foreach ($edges as $edge) {
            $graph->addEdge(
                (int) $edge['from_location_id'],
                (int) $edge['to_location_id'],
                (float) $edge['distance_km']
            );
        }
        return $graph;
    }

    /** mode: distance (Dijkstra) atau hops (BFS). */
    public static function shortest(int $start, int $end, string $mode = 'distance', bool $operationalOnly = false): ?array
    {
        $graph = self::build($operationalOnly);
        $result = $mode === 'hops' ? $graph->bfs($start, $end) : $graph->dijkstra($start, $end);
        if ($result === null) {
            return null;
        }

        $locations = [];
        foreach ($result['path'] as $nodeId) {
            $location = Location::find((int) $nodeId);
            if ($location !== null) {
                $locations[] = $location;
            }
        }

        return [
            'path' => $result['path'],
            'locations' => $locations,
            'distance' => $result['distance'] ?? null,
            'hops' => $result['hops'] ?? (count($result['path']) - 1),
            'mode' => $mode,
        ];
    }
}
