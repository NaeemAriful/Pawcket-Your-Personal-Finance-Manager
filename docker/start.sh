#!/bin/sh
set -e

: "${DB_PASSWORD:=pawcket-local}"
export DB_PASSWORD

# Apache listens on the port the host gives us (Render uses $PORT).
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Pass the database settings to PHP running under Apache.
cat > /etc/apache2/conf-enabled/pawcket-env.conf <<EOF
PassEnv DB_HOST DB_USER DB_PASSWORD DB_NAME
EOF

# Start MariaDB and wait until it accepts connections.
mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
service mariadb start
for i in $(seq 1 30); do
  mariadb-admin ping --silent && break
  sleep 1
done

# First start: create the database, the app user, the schema and the demo data.
if ! mariadb -e "USE ${DB_NAME}; SELECT 1 FROM users LIMIT 1;" >/dev/null 2>&1; then
  echo "Initialising database ${DB_NAME}"
  mariadb < /var/www/html/pawcketdb.sql
  mariadb -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
              CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
              GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
              GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'127.0.0.1';
              FLUSH PRIVILEGES;"
  (cd /var/www/html && php docker/seed.php)
fi

exec apache2-foreground
