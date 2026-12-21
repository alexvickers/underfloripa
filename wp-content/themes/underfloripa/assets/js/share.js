// Reader share buttons (template-parts/share-buttons.php).
// Shows "Compartilhar" (the system share sheet) where the browser has one,
// mostly phones, and "Copiar link" where the clipboard can be written.
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".share-buttons").forEach(function (box) {
    const url = box.dataset.shareUrl;
    const title = box.dataset.shareTitle;
    const status = box.querySelector(".share-buttons__status");

    const nativeItem = box.querySelector(".share-buttons__item--native");
    const nativeButton = box.querySelector(".share-buttons__native");

    if (nativeItem && navigator.share) {
      nativeItem.hidden = false;
      box.classList.add("has-native-share");

      nativeButton.addEventListener("click", function () {
        navigator.share({ title: title, url: url }).catch(function () {
          // Closed by the reader or not allowed: nothing to do.
        });
      });
    }

    const copyItem = box.querySelector(".share-buttons__item--copy");
    const copyButton = box.querySelector(".share-buttons__copy");

    if (copyItem && navigator.clipboard && window.isSecureContext) {
      copyItem.hidden = false;

      const text = copyButton.querySelector(".share-buttons__text");
      const iconDefault = copyButton.querySelector(".share-buttons__icon-default");
      const iconDone = copyButton.querySelector(".share-buttons__icon-done");
      let timer;

      copyButton.addEventListener("click", function () {
        navigator.clipboard.writeText(url).then(
          function () {
            text.textContent = "Link copiado";
            iconDefault.hidden = true;
            iconDone.hidden = false;
            copyButton.classList.add("is-copied");
            status.textContent = "Link copiado";

            clearTimeout(timer);
            timer = setTimeout(function () {
              text.textContent = "Copiar link";
              iconDefault.hidden = false;
              iconDone.hidden = true;
              copyButton.classList.remove("is-copied");
              status.textContent = "";
            }, 2500);
          },
          function () {
            status.textContent = "Não foi possível copiar o link";
          }
        );
      });
    }
  });
});
