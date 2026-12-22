-- P12 Fase 2 Ejercicio 1: creación del usuario de la base de datos con todos los permisos
CREATE USER IF NOT EXISTS 'DBUSERSEW'@'localhost' IDENTIFIED BY 'DBPSWDSEW';
GRANT ALL PRIVILEGES ON *.* TO 'DBUSERSEW'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;
