<?php
/**
 * POST /api/incidents/update_status.php   (used by the MDRRMO Command Center)
 * Body (JSON or form-data): { "id": 5, "status": "dispatched" }
 * status: reported | under_assessment (or "assessment") | dispatched | resolved
 * Optional protection: set ADMIN_KEY on Render and send header  X-Admin-Key: <key>
 */
require_once __DIR__ . '/../../../src/database.php';

send_cors('POST, OPTIONS');
run_endpoint(function () {
    require_method('POST');
    $key = getenv('ADMIN_KEY');
    if ($key && !hash_equals($key, $_SERVER['HTTP_X_ADMIN_KEY'] ?? '')) { fail('Not allowed.', 403); }

    $in = request_data();
    $id = filter_var($in['id'] ?? $in['incident_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = strtolower(trim((string) ($in['status'] ?? '')));
    if (in_array($status, ['assessment', 'acknowledged'], true)) { $status = 'under_assessment'; }
    if ($id === false) { fail('Incident ID is required.'); }
    if (!in_array($status, INCIDENT_STATUSES, true)) { fail('Status must be one of: ' . implode(', ', INCIDENT_STATUSES) . '.'); }

    $stmt = ensure_schema()->prepare('UPDATE public.emergency_incidents
        SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE incident_id = :id
        RETURNING incident_id, status, updated_at');
    $stmt->execute([':status' => $status, ':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) { fail('Incident not found.', 404); }
    json_out(['success' => true, 'message' => 'Incident status updated.', 'data' => format_incident($row)]);
}, 'Unable to update the incident status. Check the Render server logs.');
