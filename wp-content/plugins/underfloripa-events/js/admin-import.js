// "Importar evento" box on the Add Event screen: import from a ticket link or from pasted text.
document.addEventListener("DOMContentLoaded", function () {
  const input = document.getElementById("uf-import-url");
  const textarea = document.getElementById("uf-import-text");
  const urlPanel = document.getElementById("uf-import-url-panel");
  const textPanel = document.getElementById("uf-import-text-panel");
  const modes = document.querySelectorAll('input[name="uf-import-mode"]');
  const button = document.getElementById("uf-import-button");
  const spinner = document.getElementById("uf-import-spinner");
  const message = document.getElementById("uf-import-message");

  if (!input || !textarea || !button || typeof ufImport === "undefined") return;

  // Portuguese text, or English for users with an English profile (includes/i18n.php).
  const t = (text) => wp.i18n.__(text, "underfloripa-events");

  function mode() {
    const checked = document.querySelector('input[name="uf-import-mode"]:checked');
    return checked ? checked.value : "url";
  }

  function show(text, isError) {
    message.textContent = text;
    message.style.color = isError ? "#b32d2e" : "";
    message.style.margin = "8px 0";
  }

  function setBusy(busy) {
    button.disabled = busy;
    input.disabled = busy;
    textarea.disabled = busy;
    modes.forEach((radio) => (radio.disabled = busy));
    spinner.classList.toggle("is-active", busy);
  }

  function switchMode() {
    const isText = mode() === "text";
    urlPanel.hidden = isText;
    textPanel.hidden = !isText;
    show("", false);
  }

  function run() {
    const isText = mode() === "text";
    const value = isText ? textarea.value.trim() : input.value.trim();
    if (!value) {
      show(isText ? t("Cole o texto do evento.") : t("Cole o link da página do evento."), true);
      (isText ? textarea : input).focus();
      return;
    }

    const data = new FormData();
    data.append("action", "uf_import_event");
    data.append("nonce", ufImport.nonce);
    data.append("mode", isText ? "text" : "url");
    data.append(isText ? "text" : "url", value);

    setBusy(true);
    show(
      isText
        ? t("Lendo o texto. Isso pode levar até um minuto…")
        : t("Lendo a página do evento. Isso pode levar até um minuto…"),
      false
    );

    fetch(ufImport.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: data,
    })
      .then((response) => response.json())
      .then((json) => {
        if (json && json.success && json.data && json.data.redirect) {
          const count = json.data.count || 1;
          show(
            count > 1
              ? wp.i18n.sprintf(t("%d rascunhos criados! Abrindo a lista de eventos…"), count)
              : t("Pronto! Abrindo o rascunho…"),
            false
          );
          window.location.href = json.data.redirect;
          return;
        }
        const text =
          json && json.data && json.data.message
            ? json.data.message
            : t("Não consegui importar este evento.");
        throw new Error(text);
      })
      .catch((error) => {
        const text =
          error instanceof SyntaxError
            ? t("O servidor respondeu de um jeito inesperado. Tente de novo.")
            : error.message;
        show(text, true);
        setBusy(false);
      });
  }

  modes.forEach((radio) => radio.addEventListener("change", switchMode));
  button.addEventListener("click", run);
  // Enter in the link field imports instead of submitting the whole post form.
  input.addEventListener("keydown", function (event) {
    if (event.key === "Enter") {
      event.preventDefault();
      run();
    }
  });
  // Ctrl+Enter (or Cmd+Enter) in the text box imports; plain Enter adds a line.
  textarea.addEventListener("keydown", function (event) {
    if (event.key === "Enter" && (event.ctrlKey || event.metaKey)) {
      event.preventDefault();
      run();
    }
  });
});
