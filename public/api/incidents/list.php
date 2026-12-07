<?php
/**
 * GET /api/incidents/list.php
 * Returns emergency reports from public.emergency_incidents, newest first.
 *   ?status=reported      filter by status (case-insensitive)
 *   ?type=Flood           filter by emergency type (case-insensitive)
 *   ?limit=100            default 100, maximum 500
 *   ?format=geojson       GeoJSON FeatureCollection for Leaflet / QGIS
 * Response: { "success": true, "message": "...", "count": N, "data": [ ... ] }
 */
require_once dirname(__DIR__, 3) . '/src/database.php';

send_cors('GET, OPTIONS');
run_endpoint(function () {
    require_method('GET');
    $pdo = ensure_schema();

    $sql = 'SELECT incident_id, emergency_type, description, persons_affected, latitude, longitude,
                   gps_accuracy, status, reported_at, updated_at
            FROM public.emergency_incidents
            WHERE 1 = 1';
    $params = [];
    if (isset($_GET['status']) && $_GET['status'] !== '') { $sql .= ' AND LOWER(status) = LOWER(:status)'; $params[':status'] = $_GET['status']; }
    if (isset($_GET['type']) && $_GET['type'] !== '')     { $sql .= ' AND LOWER(emergency_type) = LOWER(:type)'; $params[':type'] = $_GET['type']; }
    $limit = (int) ($_GET['limit'] ?? 100);
    $limit = $limit < 1 ? 100 : min($limit, 500);
    $sql .= ' ORDER BY reported_at DESC, incident_id DESC LIMIT ' . $limit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = array_map('format_incident', $stmt->fetchAll());

    if (($_GET['format'] ?? '') === 'geojson') {
        json_out([
            'type' => 'FeatureCollection',
            'features' => array_map(fn ($r) => [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [$r['longitude'], $r['latitude']]],
                'properties' => $r,
            ], $rows),
        ]);
    }
    json_out(['success' => true, 'message' => 'Emergency reports retrieved successfully.', 'count' => count($rows), 'data' => $rows]);
}, 'Unable to retrieve incident reports. Check the Render server logs.');
