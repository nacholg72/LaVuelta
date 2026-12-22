class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiKey = "aCDZGbF2W9LolYOZbIkSV5jZsp0dbPm9wIMRwBH6";
    }

    async buscar() {
        const respuesta = await fetch(this.url + "?api_token=" + this.apiKey + "&search=" + encodeURIComponent(this.busqueda) + "&language=es,en");
        const datos = await respuesta.json();
        this.procesarInformacion(datos);
    }

    procesarInformacion(datos) {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Noticias"));

        if (datos.data == undefined) {
            seccion.append($("<p></p>").text("No se han podido obtener las noticias"));
        } else {
            datos.data.forEach(function (noticia) {
                const articulo = $("<article></article>");
                articulo.append($("<h4></h4>").text(noticia.title));
                articulo.append($("<p></p>").text(noticia.description));

                const enlace = $("<a></a>").attr("href", noticia.url).text(noticia.source);
                articulo.append($("<p></p>").text("Fuente: ").append(enlace));

                seccion.append(articulo);
            });
        }

        $("main").append(seccion);
    }
}

const noticias = new Noticias("Vuelta Visma");
noticias.buscar();
