class Ciclista {
    constructor(dorsal, nacionalidad, nacionalidadCodigo, nombre, apellidos, fechaNacimiento) {
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidadCodigo = nacionalidadCodigo;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
    }

    getNombreCompleto() {
        return this.nombre + " – " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

class Equipo {
    constructor(nombre, codigoUCI, pais) {
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
        this.director = "";
        this.categoria = "";
        this.web = "";
        this.alineacion = [];
    }

    rellenarAtributos() {
        this.director = "Maarten Wynants / Frans Maassen";
        this.categoria = "UCI WorldTeam";
        this.web = "https://www.lavuelta.es/es/equipo/TVL/team-visma-lease-a-bike";
    }

    datosBasicos() {
        return this.nombre + " (" + this.codigoUCI + ")";
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul><li>Directores deportivos: " + this.director + "</li><li>Categoría: " + this.categoria + "</li></ul>";
    }

    getPaginaWeb() {
        const seccion = document.querySelector("section");
        const parrafo = document.createElement("p");
        parrafo.insertAdjacentHTML("beforeend", "Ficha del equipo: <a href=\"" + this.web + "\">" + this.web + "</a>");
        seccion.appendChild(parrafo);
    }

    async leerEquipo() {
        const respuesta = await fetch("js/lavuelta.json");
        const datos = await respuesta.json();

        const miEquipo = datos.equipos.find(function (equipoLeido) {
            return equipoLeido.codigo_uci == this.codigoUCI;
        }.bind(this));

        this.alinearCiclistas(miEquipo);
        this.mostrarAlineacion();
    }

    alinearCiclistas(equipoLeido) {
        equipoLeido.corredores.forEach(function (corredor) {
            const ciclista = new Ciclista(corredor.dorsal, corredor.nacionalidad, corredor.nacionalidad_codigo,
                corredor.nombre, corredor.apellidos, corredor.fecha_nacimiento);
            this.alineacion.push(ciclista);
        }.bind(this));
    }

    mostrarAlineacion() {
        this.alineacion.sort(function (a, b) {
            return a.getDorsal() - b.getDorsal();
        });

        const seccionAlineacion = document.querySelector("main > section:last-of-type");

        this.alineacion.forEach(function (ciclista) {
            const articulo = "<article>" +
                "<h3>" + ciclista.getNombreCompleto() + "</h3>" +
                "<img src=\"multimedia/iconoCiclista.png\" alt=\"Icono de ciclista\" width=\"128\" height=\"128\" />" +
                "<p>" + ciclista.getDorsal() + "</p>" +
                "<p>" + ciclista.getInformacionAdicional() + "</p>" +
                "</article>";
            seccionAlineacion.insertAdjacentHTML("beforeend", articulo);
        });
    }
}

const equipo = new Equipo("Team Visma-Lease a Bike", "TVL", "Países Bajos");
equipo.rellenarAtributos();

const seccion = document.createElement("section");
seccion.insertAdjacentHTML("beforeend", "<h3>" + equipo.datosBasicos() + " - " + equipo.getPais() + "</h3>");
seccion.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

const encabezado = document.querySelector("main > h2");
encabezado.insertAdjacentElement("afterend", seccion);

equipo.getPaginaWeb();
equipo.leerEquipo();
