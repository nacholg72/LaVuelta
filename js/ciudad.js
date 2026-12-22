class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.poblacion = 0;
        this.longitud = 0;
        this.latitud = 0;
        this.apiKey = "2348b6eb22dcf2f74d5d5c15815efbe2";
    }

    rellenarAtributos() {
        this.poblacion = 37449;
        this.longitud = -0.231;
        this.latitud = 38.507;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul><li>Gentilicio: " + this.gentilicio + "</li><li>Población: " + this.poblacion + " habitantes</li></ul>";
    }

    escribeCoordenadas() {
        const seccion = document.querySelector("section");
        seccion.insertAdjacentHTML("beforeend", "<p>Coordenadas del punto central: longitud " + this.longitud + ", latitud " + this.latitud + "</p>");
    }

    getMeteorologia() {
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather",
            data: {
                lat: this.latitud,
                lon: this.longitud,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: this.apiKey
            },
            method: "GET",
            success: function (datos) {
                this.procesarXML(datos);
            }.bind(this),
            error: function () {
                $("main").append("<p>No se ha podido obtener la información meteorológica</p>");
            }
        });
    }

    procesarXML(datos) {
        const temperatura = $("temperature", datos).attr("value");
        const sensacion = $("feels_like", datos).attr("value");
        const humedad = $("humidity", datos).attr("value");
        const presion = $("pressure", datos).attr("value");
        const velocidadViento = $("wind speed", datos).attr("value");
        const direccionViento = $("wind direction", datos).attr("value");
        const codigoViento = $("wind direction", datos).attr("code");
        const salidaSol = new Date($("sun", datos).attr("rise") + "Z").toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" });
        const puestaSol = new Date($("sun", datos).attr("set") + "Z").toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" });
        const icono = $("weather", datos).attr("icon");
        const descripcion = $("weather", datos).attr("value");

        const hoy = new Date().toLocaleDateString("es-ES", { day: "2-digit", month: "2-digit", year: "numeric" });

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("El tiempo meteorológico hoy (" + hoy + ")"));
        seccion.append($("<img />").attr("src", "https://openweathermap.org/img/wn/" + icono + "@2x.png")
            .attr("alt", "Icono del tiempo: " + descripcion));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Temperatura: " + temperatura + " ºC"));
        lista.append($("<li></li>").text("Sensación térmica: " + sensacion + " ºC"));
        lista.append($("<li></li>").text("Humedad: " + humedad + " %"));
        lista.append($("<li></li>").text("Presión atmosférica: " + presion + " hPa"));
        lista.append($("<li></li>").text("Velocidad del viento: " + velocidadViento + " m/s"));
        lista.append($("<li></li>").text("Dirección del viento: " + direccionViento + "º (" + codigoViento + ")"));
        lista.append($("<li></li>").text("Salida del sol: " + salidaSol));
        lista.append($("<li></li>").text("Puesta del sol: " + puestaSol));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

const ciudad = new Ciudad("La Vila Joiosa/Villajoyosa", "España", "vilero");
ciudad.rellenarAtributos();

const seccion = document.createElement("section");
seccion.insertAdjacentHTML("beforeend", "<h3>" + ciudad.getCiudad() + " - " + ciudad.getPais() + "</h3>");
seccion.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

const encabezado = document.querySelector("main > h2");
encabezado.insertAdjacentElement("afterend", seccion);

ciudad.escribeCoordenadas();
ciudad.getMeteorologia();