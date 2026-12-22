class Buscador {
    constructor() {
        const lupa = document.querySelector("search > label > img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const entrada = document.querySelector("search > input");
        entrada.addEventListener("keypress", function (evento) {
            if (evento.key === "Enter") {
                this.buscar();
            }
        }.bind(this));
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search > input").value;

        if (texto != "") {
            const regexp = new RegExp(texto, "gi");
            const nodos = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let nodo = nodos.nextNode();
            while (nodo != null) {
                regexp.lastIndex = 0;
                if (regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = nodos.nextNode();
            }

            resultados.forEach(function (node) {
                if (node.parentElement != null) {
                    var new_text = node.textContent.replaceAll(regexp, '<mark>$&</mark>');
                    node.parentElement.innerHTML = new_text;
                }
            });
        }
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");
        marcas.forEach(function (marca) {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });

        document.body.normalize();
    }
}

const buscador = new Buscador();
