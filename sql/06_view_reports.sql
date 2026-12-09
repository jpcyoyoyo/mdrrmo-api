-- Part 8 Step 5 – View all submitted emergency reports
SELECT
    incident_id,
    emergency_type,
    description,
    persons_affected,
    latitude,
    longitude,
    gps_accuracy,
    photo_path,
    status,
    reported_at,
    updated_at
FROM public.emergency_incidents
ORDER BY reported_at DESC;

-- Spatial example: reports within 1 km of the Bato Municipal Hall
SELECT incident_id, emergency_type,
       ROUND(ST_Distance(geom::geography, ST_SetSRID(ST_MakePoint(124.790727, 10.327729), 4326)::geography)) AS meters_away
FROM public.emergency_incidents
WHERE ST_DWithin(geom::geography, ST_SetSRID(ST_MakePoint(124.790727, 10.327729), 4326)::geography, 1000)
ORDER BY meters_away;
