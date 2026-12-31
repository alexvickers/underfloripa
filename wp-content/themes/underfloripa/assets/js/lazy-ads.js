// Requests each theme ad (uf_the_ad() in inc/ads.php) only when its box comes
// near the screen, and none before the reader first scrolls, touches, moves the
// mouse or presses a key: Google's ad code is heavy and would hold up the page.
// Boxes hidden with CSS, like the header banner on phones, never request an ad.
document.addEventListener("DOMContentLoaded", function () {
  const boxes = document.querySelectorAll(".lazy-google-ad");
  if (!boxes.length) return;

  // Site Kit's own copy of the library is off (inc/ads.php), but an ad code
  // pasted in a widget or a post may have loaded it already.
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

  const signs = [
    "scroll",
    "wheel",
    "touchstart",
    "pointerdown",
    "mousemove",
    "keydown",
  ];

  function start() {
    signs.forEach((sign) => window.removeEventListener(sign, start));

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

  // Already scrolled: a link to a part of the page, or the back button.
  if (window.scrollY > 0) {
    start();
  } else {
    signs.forEach((sign) =>
      window.addEventListener(sign, start, { passive: true })
    );
  }
});
