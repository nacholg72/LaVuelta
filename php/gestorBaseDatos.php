<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión: servidor, usuario, contraseña y nombre de la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            $conexion->multi_query($sql);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            $conexion->multi_query($sql);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Las claves foráneas se reactivan en el bloque finally aunque se produzca un error */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            $conexion->multi_query($sql);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' reinicializada correctamente: todas las tablas están vacías.";
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                try {
                    while ($conexion->more_results() && $conexion->next_result()) {
                    }
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (Exception $e) {
                }
                $conexion->close();
            }
        }
    }

    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $archivo = null;
        try {
            $sql = rtrim(trim($this->leerScriptSQL("insertarEtapa.sql")), ";");
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            $archivo = fopen(__DIR__ . "/etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo etapas.csv.");
            }

            /* La primera línea contiene la cabecera */
            fgetcsv($archivo, 0, ";");

            $insertadas = 0;
            while (($fila = fgetcsv($archivo, 0, ";")) !== false) {
                if (count($fila) < 5) {
                    continue;
                }

                $etapa = (int) $fila[0];
                $fecha = trim($fila[1]);
                $salida = trim($fila[2]);
                $llegada = trim($fila[3]);
                $kilometros = (float) str_replace("km", "", $fila[4]);

                $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Se han cargado $insertadas etapas desde etapas.csv.";
        } catch (Exception $e) {
            return "Error al cargar las etapas (CSV): " . $e->getMessage();
        } finally {
            if ($archivo !== null && $archivo !== false) {
                fclose($archivo);
            }
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $contenido = file_get_contents(__DIR__ . "/../js/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo lavuelta.json.");
            }

            $datos = json_decode($contenido, true);
            if ($datos === null || !isset($datos["equipos"])) {
                throw new Exception("El archivo lavuelta.json no tiene un formato JSON válido.");
            }

            $sqlEquipo = rtrim(trim($this->leerScriptSQL("insertarEquipo.sql")), ";");
            $sqlCorredor = rtrim(trim($this->leerScriptSQL("insertarCorredor.sql")), ";");

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($sqlEquipo);
            $sentenciaCorredor = $conexion->prepare($sqlCorredor);

            $idEquipo = 0;
            $numeroCorredores = 0;
            foreach ($datos["equipos"] as $equipo) {
                $idEquipo++;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $numeroCorredores++;
                }
            }

            return "Se han cargado $idEquipo equipos y $numeroCorredores corredores desde lavuelta.json.";
        } catch (Exception $e) {
            return "Error al cargar los equipos y corredores (JSON): " . $e->getMessage();
        } finally {
            if ($sentenciaEquipo !== null && $sentenciaEquipo !== false) {
                $sentenciaEquipo->close();
            }
            if ($sentenciaCorredor !== null && $sentenciaCorredor !== false) {
                $sentenciaCorredor->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo abandonos.xml.");
            }

            $xml = new SimpleXMLElement($contenido);

            $sql = rtrim(trim($this->leerScriptSQL("insertarAbandono.sql")), ";");
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            $insertados = 0;
            foreach ($xml->etapa as $etapa) {
                $numeroEtapa = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $sentencia->bind_param("iis", $dorsal, $numeroEtapa, $motivo);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Se han cargado $insertados abandonos desde abandonos.xml.";
        } catch (Exception $e) {
            return "Error al cargar los abandonos (XML): " . $e->getMessage();
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $corredores = [];
            $archivo = null;
            try {
                $archivo = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo etapa21.csv.");
                }

                /* La primera línea contiene la cabecera */
                fgetcsv($archivo, 0, ";");

                while (($fila = fgetcsv($archivo, 0, ";")) !== false) {
                    if (count($fila) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor($fila[0], $fila[1], $fila[2], $fila[3], $fila[4], $fila[5], $fila[6], $fila[7]);
                }
            } catch (Exception $e) {
                throw new Exception("Error al leer etapa21.csv: " . $e->getMessage());
            } finally {
                if ($archivo !== null && $archivo !== false) {
                    fclose($archivo);
                }
            }

            return $corredores;
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(600);

        $conexion = null;
        $sentencia = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $conexion->query(rtrim(trim($this->leerScriptSQL("vaciarClasificacionEtapa.sql")), ";"));

            $sql = rtrim(trim($this->leerScriptSQL("insertarClasificacionEtapa.sql")), ";");
            $sentencia = $conexion->prepare($sql);

            $total = 0;
            $etapasSinDatos = [];

            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);
                $dorsalesInsertados = [];

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;

                    /* Se descartan las filas sin datos y los dorsales repetidos en la misma etapa */
                    if ($dorsal <= 0 || $posicion <= 0 || in_array($dorsal, $dorsalesInsertados, true)) {
                        continue;
                    }

                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();

                    $dorsalesInsertados[] = $dorsal;
                }

                if (count($dorsalesInsertados) === 0) {
                    $etapasSinDatos[] = $numEtapa;
                }
                $total += count($dorsalesInsertados);
            }

            $mensaje = "Se han cargado las clasificaciones de las etapas 1 a $etapa ($total registros).";
            if (count($etapasSinDatos) > 0) {
                $mensaje .= " Etapas sin clasificación publicada: " . implode(", ", $etapasSinDatos) . ".";
            }
            return $mensaje;
        } catch (Exception $e) {
            return "Error al obtener las clasificaciones de las etapas: " . $e->getMessage();
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query(rtrim(trim($this->leerScriptSQL("consultarUltimaEtapa.sql")), ";"));
            $fila = $resultado->fetch_assoc();
            $resultado->free();

            $etapaActual = (int) ($fila["ultima"] ?? 0);

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (Exception $e) {
            throw new Exception("Error al consultar las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada – dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sql = rtrim(trim($this->leerScriptSQL("consultarInfoEtapa.sql")), ";");
        $sentencia = $conexion->prepare($sql);
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();

            if ($fila === null) {
                return "";
            }

            $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"])->format("d/m/Y");
            return $fila["salida"] . " > " . $fila["llegada"] . " – " . $fecha;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEtapa.sql")), ";");
        $sentencia = $conexion->prepare($sql);
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $clasificacion = [];
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => (int) $fila["posicion"],
                    'dorsal'       => (int) $fila["dorsal"],
                    'ciclista'     => (string) $fila["ciclista"],
                    'nacionalidad' => (string) $fila["nacionalidad"],
                    'equipo'       => (string) $fila["equipo"],
                    'tiempo'       => (string) $fila["tiempo"]
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa (con bonificaciones y penalizaciones) */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionGeneral.sql")), ";");
        $sentencia = $conexion->prepare($sql);
        try {
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $clasificacion = [];
            $posicion = 0;
            while ($fila = $resultado->fetch_assoc()) {
                $posicion++;
                $clasificacion[] = [
                    'posicion'     => $posicion,
                    'dorsal'       => (int) $fila["dorsal"],
                    'ciclista'     => (string) $fila["ciclista"],
                    'nacionalidad' => (string) $fila["nacionalidad"],
                    'equipo'       => (string) $fila["equipo"],
                    'tiempo'       => (string) $fila["tiempo_total"]
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEquipos.sql")), ";");
        $sentencia = $conexion->prepare($sql);
        try {
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            /* Agrupa los tiempos por etapa y equipo (la consulta ya los devuelve ordenados de menor a mayor) */
            $tiemposPorEtapa = [];
            $equipos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $idEquipo = (int) $fila["id_equipo"];
                $tiemposPorEtapa[(int) $fila["etapa"]][$idEquipo][] = (int) $fila["tiempo_segundos"];
                $equipos[$idEquipo] = [
                    'codigo_uci' => (string) $fila["codigo_uci"],
                    'equipo'     => (string) $fila["equipo"]
                ];
            }

            /* Suma de los 3 mejores tiempos de cada equipo en cada etapa, acumulada para todas las etapas */
            $totales = [];
            foreach ($tiemposPorEtapa as $tiemposEquipos) {
                foreach ($tiemposEquipos as $idEquipo => $tiempos) {
                    $totales[$idEquipo] = ($totales[$idEquipo] ?? 0) + array_sum(array_slice($tiempos, 0, 3));
                }
            }

            asort($totales);

            $clasificacion = [];
            $posicion = 0;
            foreach ($totales as $idEquipo => $segundos) {
                $posicion++;
                $clasificacion[] = [
                    'posicion'   => $posicion,
                    'codigo_uci' => $equipos[$idEquipo]['codigo_uci'],
                    'equipo'     => $equipos[$idEquipo]['equipo'],
                    'tiempo'     => sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60)
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
