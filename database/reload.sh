rm database.db
sqlite3 database.db < tables.sql
sqlite3 database.db < testData.sql
php hash_passwords.php