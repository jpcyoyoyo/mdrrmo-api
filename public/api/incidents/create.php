<?php
/**
 * POST /api/incidents/create.php
 * Receives an emergency report from the MDRRMO Constituents Website and saves it
 * in public.emergency_incidents (PostgreSQL + PostGIS).
 *
 * Request: multipart/form-data (FormData from the website)
 *   emergency_type*   Flood | Fire | Landslide | Road Accident | Medical Emergency | Storm/Typhoon | Earthquake | Other
 *   description*      text, up to 5000 characters
 *   persons_affected* whole number, 0 or more
 *   latitude*         -90 to 90
 *   longitude*        -180 to 180
 *   gps_accuracy      meters, 0 or more (optional)
 *   photo             JPEG/PNG/WEBP/GIF up to 5 MB (optional) – validated only, NOT stored
 *
 * Response 201: { "success": true, "message": "...", "incident_id": 12, "reported_at": "..." }
 */
require_once __DIR__ . '/../../../src/database.php';

send_cors('POST, OPTIONS');
run_endpoint(function () {
    require_method('POST');
    $in = request_data();
    $errors = [];

    $type = trim((string) ($in['emergency_type'] ?? ''));
    $canonical = null;
    foreach (EMERGENCY_TYPES as $t) { if (strcasecmp($t, $type) === 0) { $canonical = $t; } }
    if ($canonical === null) { $errors['emergency_type'] = 'Emergency type must be one of: ' . implode(', ', EMERGENCY_TYPES) . '.'; }

    $description = trim((string) ($in['description'] ?? ''));
    if ($description === '')                          { $errors['description'] = 'Incident description is required.'; }
    elseif (strlen($description) > MAX_DESCRIPTION_BYTES) { $errors['description'] = 'Incident description must be 5000 characters or fewer.'; }

    $persons = filter_var($in['persons_affected'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($persons === false) { $errors['persons_affected'] = 'Persons affected must be a whole number of 0 or more.'; }

    $lat = filter_var($in['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $lng = filter_var($in['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lat < -90 || $lat > 90)    { $errors['latitude'] = 'Latitude is required and must be between -90 and 90.'; }
    if ($lng === false || $lng < -180 || $lng > 180)  { $errors['longitude'] = 'Longitude is required and must be between -180 and 180.'; }

    $acc = $in['gps_accuracy'] ?? '';
    $acc = ($acc === '' || $acc === null) ? null : filter_var($acc, FILTER_VALIDATE_FLOAT);
    if ($acc === false || ($acc !== null && $acc < 0)) { $errors['gps_accuracy'] = 'GPS accuracy must be a number of 0 or more.'; }

    // Optional photo: checked for size and type, but not stored (photo_path stays NULL).
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['photo'];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_PHOTO_BYTES) {
            $errors['photo'] = 'Photo must be 5 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                $errors['photo'] = 'Photo must be a JPEG, PNG, WEBP or GIF image.';
            }
        }
    }

    if ($errors) { fail('Please correct the highlighted fields.', 422, $errors); }

    $pdo = ensure_schema();
    $stmt = $pdo->prepare('
        INSERT INTO public.emergency_incidents
            (emergency_type, latitude, longitude, gps_accuracy, geom, description, persons_affected, status, reported_at, updated_at)
        VALUES
            (:emergency_type, :latitude, :longitude, :gps_accuracy,
             ST_SetSRID(ST_MakePoint(:geom_longitude, :geom_latitude), 4326),
             :description, :persons_affected, \'reported\', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        RETURNING incident_id, reported_at');
    $stmt->execute([
        ':emergency_type'   => $canonical,
        ':latitude'         => $lat,
        ':longitude'        => $lng,
        ':gps_accuracy'     => $acc,
        ':geom_longitude'   => $lng,
        ':geom_latitude'    => $lat,
        ':description'      => $description,
        ':persons_affected' => $persons,
    ]);
    $row = $stmt->fetch();

    json_out([
        'success'     => true,
        'message'     => 'Emergency report submitted successfully.',
        'incident_id' => (int) $row['incident_id'],
        'reported_at' => iso_time($row['reported_at']),
    ], 201);
}, 'Unable to submit the emergency report. Check the Render server logs.');
