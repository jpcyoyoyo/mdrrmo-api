-- Part 7 Step 3 – Check whether PostGIS is installed (no rows = not installed yet)
SELECT extname, extversion
FROM pg_extension
WHERE extname = 'postgis';
