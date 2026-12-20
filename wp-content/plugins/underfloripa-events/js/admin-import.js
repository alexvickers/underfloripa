// "Importar evento" box on the Add Event screen.
document.addEventListener("DOMContentLoaded", function () {
  const input = document.getElementById("uf-import-url");
  const button = document.getElementById("uf-import-button");
  const spinner = document.getElementById("uf-import-spinner");
  const message = document.getElementById("uf-import-message");

  if (!input || !button || typeof ufImport === "undefined") return;

  function show(text, isError) {
    message.textContent = text;
    message.style.color = isError ? "#b32d2e" : "";
    message.style.margin = "8px 0";
  }

  function run() {
    const url = input.value.trim();
    if (!url) {
      show("Cole o link da página do evento.", true);
      input.focus();
      return;
    }

    const data = new FormData();
    data.append("action", "uf_import_event");
    data.append("nonce", ufImport.nonce);
    data.append("url", url);

    button.disabled = true;
    input.disabled = true;
    spinner.classList.add("is-active");
    show("Lendo a página do evento. Isso pode levar até um minuto…", false);

    fetch(ufImport.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: data,
    })
      .then((response) => response.json())
      .then((json) => {
        if (json && json.success && json.data && json.data.redirect) {
          show("Pronto! Abrindo o rascunho…", false);
          window.location.href = json.data.redirect;
          return;
        }
        const text =
          json && json.data && json.data.message
            ? json.data.message
            : "Não consegui importar este evento.";
        throw new Error(text);
      })
      .catch((error) => {
        const text =
          error instanceof SyntaxError
            ? "O servidor respondeu de um jeito inesperado. Tente de novo."
            : error.message;
        show(text, true);
        button.disabled = false;
        input.disabled = false;
        spinner.classList.remove("is-active");
      });
  }

  button.addEventListener("click", run);
  // Enter in the field imports instead of submitting the whole post form.
  input.addEventListener("keydown", function (event) {
    if (event.key === "Enter") {
      event.preventDefault();
      run();
    }
  });
});
