class Etapa {
    #xml;
    #documento;

    constructor() {
        this.#xml = "";
        this.#documento = null;

        const entrada = document.querySelector("#archivoXML");
        entrada.addEventListener("change", this.cargarArchivo.bind(this));
    }

    cargarArchivo(evento) {
        const archivo = evento.target.files[0];
        const lector = new FileReader();

        lector.onload = function () {
            this.#xml = lector.result;
            this.procesarXML();
        }.bind(this);

        lector.readAsText(archivo);
    }

    procesarXML() {
        this.#documento = $($.parseXML(this.#xml));

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }

    formatearTiempo(tiempo) {
        return tiempo.replace("PT", "").replace("H", " h ").replace("M", " min ").replace("S", " s").trim();
    }

    formatearFecha(fecha) {
        return fecha.split("-").reverse().join("/");
    }

    actualizarTitulo() {
        const etapa = this.#documento.find("etapa");
        const numero = etapa.children("numeroEtapa").text();
        const salida = etapa.children("lugarSalida").text();
        const meta = etapa.children("lugarLlegada").text();
        const fecha = this.formatearFecha(etapa.children("fecha").text());

        $("main > h2").text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral() {
        const etapa = this.#documento.find("etapa");
        const salida = etapa.children("coordenadasSalida");
        const meta = etapa.children("coordenadasMeta");

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + etapa.children("longitud").text() + " km"));
        lista.append($("<li></li>").text("Desnivel: " + etapa.children("desnivel").text() + " m"));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.formatearTiempo(etapa.children("tiempoGanador").text())));
        lista.append($("<li></li>").text("Coordenadas de la salida: longitud " + salida.children("longitud").text() +
            ", latitud " + salida.children("latitud").text() + ", altitud " + salida.children("altitud").text() + " m"));
        lista.append($("<li></li>").text("Coordenadas de la meta: longitud " + meta.children("longitud").text() +
            ", latitud " + meta.children("latitud").text() + ", altitud " + meta.children("altitud").text() + " m"));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));
        const referencias = $("<ul></ul>");
        etapa.find("referencia").each(function () {
            const url = $(this).text();
            const enlace = $("<a></a>").attr("href", url).attr("target", "_blank").text(url);
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main").append(seccion);
    }

    crearClasificacion(seccion, titulo, elementos, etiquetaNombre) {
        seccion.append($("<h4></h4>").text(titulo));

        const lista = $("<ol></ol>");
        elementos.each(function (indice, elemento) {
            let texto = $(elemento).children(etiquetaNombre).text() + ": " + this.formatearTiempo($(elemento).children("tiempo").text());
            const diferencia = $(elemento).children("diferencia");
            if (diferencia.length > 0) {
                texto = texto + " (+" + this.formatearTiempo(diferencia.text()) + ")";
            }
            lista.append($("<li></li>").text(texto));
        }.bind(this));

        seccion.append(lista);
    }

    generarClasificaciones() {
        const etapa = this.#documento.find("etapa");

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));
        this.crearClasificacion(seccion, "Clasificación de la etapa", etapa.find("clasificacionEtapa corredor"), "nombreCorredor");
        this.crearClasificacion(seccion, "Clasificación general", etapa.find("clasificacionGeneral corredor"), "nombreCorredor");
        this.crearClasificacion(seccion, "Clasificación general por equipos", etapa.find("clasificacionEquipos equipo"), "nombreEquipo");

        $("main").append(seccion);
    }

    generarMultimedia() {
        const etapa = this.#documento.find("etapa");

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        etapa.find("foto").each(function () {
            seccion.append($("<img />").attr("src", $(this).text()).attr("alt", "Fotografía de la etapa"));
        });

        etapa.find("video").each(function () {
            const video = $("<video></video>").attr("controls", "controls").attr("src", $(this).text());
            video.text("Tu navegador no soporta el reproductor de vídeo.");
            seccion.append(video);
        });

        etapa.find("podcast").each(function () {
            const audio = $("<audio></audio>").attr("controls", "controls").attr("src", $(this).text());
            audio.text("Tu navegador no soporta el reproductor de audio.");
            seccion.append(audio);
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img />").attr("src", "xml/altimetria.svg").attr("alt", "Gráfico de la altimetría de la etapa"));

        $("main").append(seccion);
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

class CargadorKML {
    #ruta_kml;
    #xml;
    #puntos_kml;
    #salida;

    constructor(ruta_kml) {
        this.#ruta_kml = ruta_kml;
        this.#xml = "";
        this.#puntos_kml = [];
        this.#salida = null;
    }

    async leerArchivoKML() {
        const respuesta = await fetch(this.#ruta_kml);
        this.#xml = await respuesta.text();

        this.procesarArchivoKML();
        this.insertarCapaKML();
    }

    procesarArchivoKML() {
        const kml = $($.parseXML(this.#xml));

        const coordenadas = kml.find("LineString coordinates").text().trim().split(/\s+/);
        coordenadas.forEach(function (punto) {
            const valores = punto.split(",");
            this.#puntos_kml.push([parseFloat(valores[1]), parseFloat(valores[0])]);
        }.bind(this));

        const valoresSalida = kml.find("Placemark Point coordinates").first().text().trim().split(",");
        this.#salida = [parseFloat(valoresSalida[1]), parseFloat(valoresSalida[0])];
    }

    insertarCapaKML() {
        $("main").append($("<h3></h3>").text("Mapa dinámico"));
        const contenedor = $("<div></div>");
        $("main").append(contenedor);

        const mapa = L.map(contenedor[0]).setView(this.#salida, 9);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

        L.marker(this.#salida).addTo(mapa).bindPopup("Salida de la etapa");

        L.polyline(this.#puntos_kml, { color: "#684b41", weight: 4 }).addTo(mapa);
    }
}

const etapa = new Etapa();
