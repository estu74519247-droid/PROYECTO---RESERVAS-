// ==================================================
// PRIMELAB - SELECCIÓN DE PERFILES
// ==================================================

document.addEventListener("DOMContentLoaded", () => {
  // 1. Elementos principales

  const selector = document.getElementById("selectorPerfiles");
  const contenedor = document.getElementById("contenedorFormulario");
  const panelAcceso = document.getElementById("portalAccess");
  const etiquetaSeccion = document.querySelector(".section-tag b");

  if (!selector || !contenedor || !panelAcceso) {
    return;
  }

  // 2. Configuración de los perfiles

  const perfiles = {
    paciente: {
      ruta: "index.html",
      pagina: "login",
      seccion: "PACIENTE",
      titulo: "Ingreso de pacientes — PrimeLab",
    },

    medico: {
      ruta: "medico_login.html",
      pagina: "medico_login",
      seccion: "MÉDICO",
      titulo: "Acceso de médicos — PrimeLab",
    },

    administrador: {
      ruta: "admin_login.html",
      pagina: "admin",
      seccion: "ADMIN",
      titulo: "Acceso administrativo — PrimeLab",
    },

    registro: {
      ruta: "registro.html",
      pagina: "registro",
      seccion: "REGISTRO",
      titulo: "Registrar paciente — PrimeLab",
    },
  };

  let cargando = false;
  let ultimoAcceso = null;

  // Detectar el perfil recibido desde PHP

  const parametros = new URLSearchParams(window.location.search);
  const perfilInicial = parametros.get("perfil");

  if (
    perfilInicial &&
    Object.prototype.hasOwnProperty.call(perfiles, perfilInicial)
  ) {
    ultimoAcceso = selector.querySelector(`[data-perfil="${perfilInicial}"]`);

    cargarFormulario(perfilInicial);
  }

  // 3. Detectar la selección de un perfil

  panelAcceso.addEventListener("click", (evento) => {
    const opcion = evento.target.closest("[data-perfil]");

    if (!opcion) {
      return;
    }

    // Respetar los atajos normales del navegador

    if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) {
      return;
    }

    evento.preventDefault();

    if (cargando) {
      return;
    }

    if (selector.contains(opcion)) {
      ultimoAcceso = opcion;
    }

    // Actualizar la URL sin recargar la página

    const nuevaUrl = new URL("inicio.html", window.location.href);

    nuevaUrl.searchParams.set("perfil", opcion.dataset.perfil);

    window.history.replaceState(null, "", nuevaUrl);

    cargarFormulario(opcion.dataset.perfil);
  });

  // 4. Cargar el formulario existente

  async function cargarFormulario(nombrePerfil) {
    const perfil = perfiles[nombrePerfil];

    if (!perfil || cargando) {
      return;
    }

    cargando = true;

    panelAcceso.setAttribute("aria-busy", "true");

    try {
      // Solicitar el formulario original al servidor

      const respuesta = await fetch(perfil.ruta);

      if (!respuesta.ok) {
        throw new Error("No se pudo cargar el formulario.");
      }

      const contenidoHTML = await respuesta.text();

      // Convertir la respuesta en un documento HTML

      const parser = new DOMParser();

      const documento = parser.parseFromString(contenidoHTML, "text/html");

      const formularioOriginal = documento.querySelector(".login-card");

      if (
        !formularioOriginal ||
        documento.body.dataset.page !== perfil.pagina
      ) {
        throw new Error("El formulario no es válido.");
      }

      // Crear una copia del formulario original

      const formulario = document.importNode(formularioOriginal, true);

      // 5. Adaptar los enlaces al nuevo portal

      const enlacesAnteriores = [
        "index.html",
        "medico_login.html",
        "admin_login.html",
        "inicio.html",
      ];

      formulario.querySelectorAll(".login-foot a").forEach((enlace) => {
        const destino = enlace.getAttribute("href");

        // Abrir el registro dentro del portal

        if (destino === "registro.html") {
          enlace.setAttribute("href", "inicio.html?perfil=registro");
          enlace.dataset.perfil = "registro";
          return;
        }

        // Regresar del registro al formulario del paciente

        if (
          nombrePerfil === "registro" &&
          (destino === "index.html" ||
            destino === "inicio.html?perfil=paciente")
        ) {
          enlace.setAttribute("href", "inicio.html?perfil=paciente");
          enlace.dataset.perfil = "paciente";
          return;
        }

        // Eliminar los antiguos enlaces entre perfiles

        if (enlacesAnteriores.includes(destino)) {
          const parrafo = enlace.closest("p");

          if (parrafo) {
            parrafo.remove();
          } else {
            enlace.remove();
          }
        }
      });

      // 6. Crear el botón para regresar

      const botonVolver = document.createElement("button");

      botonVolver.type = "button";
      botonVolver.className = "portal-back";

      botonVolver.textContent = "← Volver a los accesos";

      botonVolver.addEventListener("click", mostrarSelector);

      // 7. Mostrar el formulario en el panel derecho

      contenedor.replaceChildren(botonVolver, formulario);

      selector.hidden = true;
      selector.querySelector("#alertBox")?.setAttribute("id", "alertPortal");
      contenedor.hidden = false;

      panelAcceso.removeAttribute("aria-labelledby");

      panelAcceso.setAttribute("aria-label", perfil.titulo);

      contenedor.classList.remove("portal-enter");

      void contenedor.offsetWidth;

      contenedor.classList.add("portal-enter");

      // 8. Actualizar la información de la página

      document.body.dataset.page = perfil.pagina;

      document.title = perfil.titulo;

      if (etiquetaSeccion) {
        etiquetaSeccion.textContent = perfil.seccion;
      }

      // 9. Reutilizar funciones del JavaScript original

      if (typeof mostrarMensajeUrl === "function") {
        mostrarMensajeUrl();
      }
      if (typeof configurarCamposNumericos === "function") {
        configurarCamposNumericos();
      }

      if (typeof configurarCamposTexto === "function") {
        configurarCamposTexto();
      }

      if (typeof configurarVerContrasena === "function") {
        configurarVerContrasena();
      }

      // Activar las funciones específicas del registro

      if (nombrePerfil === "registro") {
        if (typeof configurarAutoConsultaDni === "function") {
          configurarAutoConsultaDni();
        }

        if (typeof mejorarSelects === "function") {
          mejorarSelects();
        }
      }
      // 10. Facilitar la navegación con teclado

      const titulo = formulario.querySelector("h1, h2");

      if (titulo) {
        titulo.setAttribute("tabindex", "-1");

        titulo.focus();
      }
    } catch (error) {
      console.error("PrimeLab: error al cargar el perfil.", error);

      // Alternativa si falla la carga dinámica:
      // abrir el formulario original en la misma pestaña.

      const urlAlternativa = new URL(perfil.ruta, window.location.href);

      const parametrosActuales = new URLSearchParams(window.location.search);

      parametrosActuales.delete("perfil");

      urlAlternativa.search = parametrosActuales.toString();

      window.location.href = urlAlternativa.href;
    } finally {
      cargando = false;

      panelAcceso.removeAttribute("aria-busy");
    }
  }

  // 11. Regresar a la selección de perfiles

  function mostrarSelector() {
    // Limpiar los parámetros de la URL

    window.history.replaceState(null, "", "inicio.html");

    contenedor.hidden = true;

    contenedor.replaceChildren();

    selector.hidden = false;
    selector.querySelector("#alertPortal")?.setAttribute("id", "alertBox");

    // Limpiar los mensajes anteriores

    const alerta = selector.querySelector("#alertBox");

    if (alerta) {
      alerta.textContent = "";
      alerta.className = "alert";
    }

    panelAcceso.removeAttribute("aria-label");

    panelAcceso.setAttribute("aria-labelledby", "access-title");

    selector.classList.remove("portal-enter");

    void selector.offsetWidth;

    selector.classList.add("portal-enter");

    document.body.dataset.page = "inicio";

    document.title = "Bienvenido a PrimeLab";

    if (etiquetaSeccion) {
      etiquetaSeccion.textContent = "PORTAL DE ACCESO";
    }

    if (ultimoAcceso) {
      ultimoAcceso.focus();
    }
  }
});
