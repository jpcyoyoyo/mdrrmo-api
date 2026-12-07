-- Part 7 – Verify the 12 columns of public.emergency_incidents
SELECT column_name, data_type, is_nullable
FROM information_schema.columns
WHERE table_schema = 'public' AND table_name = 'emergency_incidents'
ORDER BY ordinal_position;
