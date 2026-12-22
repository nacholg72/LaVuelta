class Formulario {
    constructor() {
        this.puntuacion = 0;
        this.dureza = "";
        this.descripcion = "";
        this.usuario = "";

        const boton = document.querySelector('form button[type="submit"]');
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault();

        const form = event.target.closest("form");
        this.puntuacion = 0;

        if (form.querySelector('input[name="numero-etapa"]').value === "9") {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="fecha"]').value === "2026-08-30") {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="salida"]').value === "la-vila-joiosa") {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="llegada"]').value === "alto-de-aitana") {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="tipo"][value="montana"]').checked) {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="hito"][value="puerto-de-montana"]').checked || form.querySelector('input[name="hito"][value="sprint-intermedio"]').checked) {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="longitud"]').value === "187.4") {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="desnivel"]').value === "5100") {
            this.puntuacion++;
        }

        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="participante"]').value;

        this.calificar();
    }

    calificar() {
        const parrafo = document.createElement("p");
        parrafo.textContent = this.usuario + " has obtenido " + this.puntuacion + " puntos, la dureza que has asignado a la etapa es " + this.dureza + " y tu descripción " + this.descripcion;

        const form = document.querySelector("form");
        form.insertAdjacentElement("afterend", parrafo);
    }
}

const formulario = new Formulario();
