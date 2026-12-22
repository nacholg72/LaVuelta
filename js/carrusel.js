class Carrusel {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {
        $.ajax({
            dataType: "jsonp",
            url: "https://api.flickr.com/services/feeds/photos_public.gne",
            jsonp: "jsoncallback",
            data: {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            },
            method: "GET",
            success: function (datos) {
                this.procesarJSONFotografias(datos);
                this.mostrarFotografias();
            }.bind(this),
            error: function () {
                $("main > h2").after("<p>No se han podido obtener las fotografías de Flickr</p>");
            }
        });
    }

    procesarJSONFotografias(datos) {
        for (let i = 0; i <= this.maximo; i++) {
            const foto = {
                url: datos.items[i].media.m.replace("_m.", "_z."),
                titulo: datos.items[i].title
            };
            this.fotografias.push(foto);
        }
    }

    mostrarFotografias() {
        const articulo = $("<article></article>");
        articulo.append($("<h2></h2>").text("Instantáneas de LaVuelta"));
        articulo.append($("<img />").attr("src", this.fotografias[this.actual].url)
            .attr("alt", "Instantánea de La Vuelta: " + this.fotografias[this.actual].titulo));

        $("main > h2").after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual++;
        if (this.actual > this.maximo) {
            this.actual = 0;
        }

        $("article h2 + img").attr("src", this.fotografias[this.actual].url)
            .attr("alt", "Instantánea de La Vuelta: " + this.fotografias[this.actual].titulo);
    }
}
