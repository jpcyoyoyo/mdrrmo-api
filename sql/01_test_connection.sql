-- Part 7 Step 2 – Test your database connection (pgAdmin 4 → Query Tool → F5)
SELECT
    current_database() AS database_name,
    current_user       AS connected_user,
    version()          AS postgresql_version;
