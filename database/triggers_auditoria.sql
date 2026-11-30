-- ====================================================================
-- TRIGGERS NATIVOS DE AUDITORÍA HACIA BASE DE DATOS DEDICADA
-- Base de datos origen: control_db
-- Base de datos destino: control_auditoria_db
-- ====================================================================

-- 1. Trigger de actualización en productos
DROP TRIGGER IF EXISTS control_db.trg_audit_productos_update;
DELIMITER //
CREATE TRIGGER control_db.trg_audit_productos_update
AFTER UPDATE ON control_db.productos
FOR EACH ROW
BEGIN
    INSERT INTO control_auditoria_db.registro_auditoria 
    (tipo_evento, modulo_afectado, id_registro_afectado, valores_anteriores, valores_nuevos, origen, created_at)
    VALUES (
        'actualizacion',
        'productos',
        NEW.id,
        JSON_OBJECT('nombre', OLD.nombre, 'precio', OLD.precio, 'sku', OLD.sku, 'categoria_id', OLD.categoria_id),
        JSON_OBJECT('nombre', NEW.nombre, 'precio', NEW.precio, 'sku', NEW.sku, 'categoria_id', NEW.categoria_id),
        'trigger_mysql',
        NOW()
    );
END //
DELIMITER ;

-- 2. Trigger de creación en ventas
DROP TRIGGER IF EXISTS control_db.trg_audit_ventas_insert;
DELIMITER //
CREATE TRIGGER control_db.trg_audit_ventas_insert
AFTER INSERT ON control_db.ventas
FOR EACH ROW
BEGIN
    INSERT INTO control_auditoria_db.registro_auditoria 
    (almacen_id, tipo_evento, modulo_afectado, id_registro_afectado, valores_anteriores, valores_nuevos, origen, created_at)
    VALUES (
        NEW.almacen_id,
        'creacion',
        'ventas',
        NEW.id,
        NULL,
        JSON_OBJECT('serie', NEW.serie, 'correlativo', NEW.correlativo, 'total', NEW.total, 'cliente_id', NEW.cliente_id),
        'trigger_mysql',
        NOW()
    );
END //
DELIMITER ;

-- 3. Trigger de creación en compras
DROP TRIGGER IF EXISTS control_db.trg_audit_compras_insert;
DELIMITER //
CREATE TRIGGER control_db.trg_audit_compras_insert
AFTER INSERT ON control_db.compras
FOR EACH ROW
BEGIN
    INSERT INTO control_auditoria_db.registro_auditoria 
    (almacen_id, tipo_evento, modulo_afectado, id_registro_afectado, valores_anteriores, valores_nuevos, origen, created_at)
    VALUES (
        NEW.almacen_id,
        'creacion',
        'compras',
        NEW.id,
        NULL,
        JSON_OBJECT('serie', NEW.serie, 'correlativo', NEW.correlativo, 'total', NEW.total, 'proveedor_id', NEW.proveedor_id),
        'trigger_mysql',
        NOW()
    );
END //
DELIMITER ;

-- 4. Trigger de actualización en configuraciones del sistema
DROP TRIGGER IF EXISTS control_db.trg_audit_configuraciones_update;
DELIMITER //
CREATE TRIGGER control_db.trg_audit_configuraciones_update
AFTER UPDATE ON control_db.configuraciones_sistema
FOR EACH ROW
BEGIN
    INSERT INTO control_auditoria_db.registro_auditoria 
    (tipo_evento, modulo_afectado, id_registro_afectado, valores_anteriores, valores_nuevos, origen, created_at)
    VALUES (
        'actualizacion',
        'parametros',
        NEW.id,
        JSON_OBJECT('clave', OLD.clave, 'valor', OLD.valor),
        JSON_OBJECT('clave', NEW.clave, 'valor', NEW.valor),
        'trigger_mysql',
        NOW()
    );
END //
DELIMITER ;
