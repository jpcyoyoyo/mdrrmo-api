<?php
/**
 * GET /api/incidents/view.php?id=5
 * Returns one emergency report from public.emergency_incidents.
 */
require_once __DIR__ . '/../../../src/database.php';

send_cors('GET, OPTIONS');
run_endpoint(function () {
    require_method('GET');
    if (!isset($_GET['id'])) { fail('Incident ID is required.', 400); }
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) { fail('Incident ID must be a positive whole number.', 400); }

    $stmt = ensure_schema()->prepare('SELECT incident_id, emergency_type, description, persons_affected, latitude, longitude,
            gps_accuracy, photo_path, status, reported_at, updated_at
        FROM public.emergency_incidents WHERE incident_id = :id');
    $stmt->execute([':id' => $id]);
    $incident = $stmt->fetch();
    if (!$incident) { fail('Incident not found.', 404); }
    json_out(['success' => true, 'data' => format_incident($incident)]);
}, 'Unable to retrieve the incident. Check the Render server logs.');
