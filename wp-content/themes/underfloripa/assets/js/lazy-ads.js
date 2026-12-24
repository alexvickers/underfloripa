// Requests each theme ad (uf_the_ad() in inc/ads.php) only when its box comes
// near the screen. Boxes hidden with CSS, like the header banner on phones,
// never request an ad.
document.addEventListener("DOMContentLoaded", function () {
  const boxes = document.querySelectorAll(".lazy-google-ad");
  if (!boxes.length) return;

  // Site Kit and the sidebar ads usually load Google's library already.
  function loadLibrary(client) {
    if (
      document.querySelector(
        'script[src*="adsbygoogle.js"], script[data-cmplz-src*="adsbygoogle.js"]'
      )
    ) {
      return;
    }
    const script = document.createElement("script");
    script.async = true;
    script.crossOrigin = "anonymous";
    script.src =
      "https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=" +
      client;
    document.head.appendChild(script);
  }

  function requestAd(box) {
    const ad = box.querySelector("ins");
    if (!ad || ad.classList.contains("adsbygoogle")) return;

    // Google fills the first unfilled .adsbygoogle on the page, so the class is
    // added only now, right before the request.
    ad.classList.add("adsbygoogle");
    loadLibrary(ad.dataset.adClient);
    (window.adsbygoogle = window.adsbygoogle || []).push({});
  }

  let started = false;
  function start() {
    if (started) return;
    started = true;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          observer.unobserve(entry.target);
          requestAd(entry.target);
        });
      },
      { rootMargin: "600px 0px" }
    );
    boxes.forEach((box) => observer.observe(box));
  }

  // main.css loads without blocking the page (media="print" until it arrives).
  // Before it applies, positions are wrong and the header banner is visible on
  // phones, so wait for it.
  const css = document.getElementById("underfloripa-main-css");
  if (css && css.media === "print") {
    css.addEventListener("load", start);
    window.addEventListener("load", start);
  } else {
    start();
  }
});
