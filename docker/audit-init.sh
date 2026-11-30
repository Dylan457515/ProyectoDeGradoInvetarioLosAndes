#!/bin/bash
# El entrypoint de MySQL ejecuta los archivos .sh de inicialización.
case "$AUDIT_READ_PASSWORD" in
    ''|*[!a-fA-F0-9]*) echo "DB_AUDITORIA_PASSWORD debe ser hexadecimal" >&2; exit 1 ;;
esac
MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket -u root --database="$MYSQL_DATABASE" <<SQL
CREATE TABLE IF NOT EXISTS registro_auditoria (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    evento_uuid CHAR(36) NOT NULL UNIQUE,
    almacen_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    tipo_evento VARCHAR(32) NOT NULL,
    modulo_afectado VARCHAR(64) NOT NULL,
    id_registro_afectado BIGINT UNSIGNED NULL,
    valores_anteriores JSON NULL,
    valores_nuevos JSON NULL,
    origen VARCHAR(40) NOT NULL,
    direccion_ip VARCHAR(45) NULL,
    agente_usuario VARCHAR(255) NULL,
    created_at DATETIME(6) NOT NULL,
    INDEX (almacen_id, id), INDEX (tipo_evento, id), INDEX (modulo_afectado, id), INDEX (created_at)
) ENGINE=InnoDB;
CREATE USER IF NOT EXISTS 'aud_read'@'%' IDENTIFIED BY '${AUDIT_READ_PASSWORD}';
GRANT SELECT ON \`${MYSQL_DATABASE}\`.registro_auditoria TO 'aud_read'@'%';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'aud_sync'@'%';
GRANT SELECT, INSERT ON \`${MYSQL_DATABASE}\`.registro_auditoria TO 'aud_sync'@'%';
SQL
