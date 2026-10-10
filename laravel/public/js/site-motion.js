(function () {
    "use strict";

    if (!("IntersectionObserver" in window) || !("MutationObserver" in window) ||
            window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        return;
    }

    var selector = [
        ".section-title", ".home-editorial__copy", ".home-editorial__visual",
        ".home-products-head", ".home-products-more", ".bzz-footer-column",
        ".bzz-section-heading", ".bzz-product-card", ".bzz-testimonial-card",
        ".bzz-whatsapp-contact-card", ".bzz-contact-form-card",
        ".bzz-checkout-card", ".checkout__order", ".eaide-panel"
    ].join(", ");
    var seen = new WeakSet();
    var watchedBadges = new WeakSet();
    var scheduled = false;
    var revealObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add("ed-reveal-visible");
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: "0px 0px 32px 0px" });

    function watchCartBadges() {
        document.querySelectorAll(".icon_bag_alt").forEach(function (icon) {
            var link = icon.closest("a");
            var badge = link && link.querySelector(".tip");
            if (!badge || watchedBadges.has(badge)) return;
            watchedBadges.add(badge);
            var count = badge.textContent;
            new MutationObserver(function () {
                if (badge.textContent === count) return;
                count = badge.textContent;
                badge.classList.remove("ed-cart-count-pop");
                void badge.offsetWidth;
                badge.classList.add("ed-cart-count-pop");
            }).observe(badge, { childList: true, characterData: true, subtree: true });
        });
    }

    function scan() {
        scheduled = false;
        document.querySelectorAll(selector).forEach(function (element, index) {
            if (seen.has(element)) return;
            seen.add(element);
            element.style.setProperty("--ed-motion-delay", ((index % 4) * 55) + "ms");
            element.classList.add("ed-reveal");
            if (element.getBoundingClientRect().bottom < 0) {
                element.classList.add("ed-reveal-visible");
            } else {
                revealObserver.observe(element);
            }
        });
        watchCartBadges();
    }

    function scheduleScan() {
        if (scheduled) return;
        scheduled = true;
        window.requestAnimationFrame(scan);
    }

    function start() {
        document.documentElement.classList.add("ed-motion-enabled");
        scan();
        new MutationObserver(function (records) {
            if (records.some(function (record) { return record.addedNodes.length > 0; })) {
                scheduleScan();
            }
        }).observe(document.body, { childList: true, subtree: true });
        document.addEventListener("click", function (event) {
            var button = event.target.closest("[data-add-to-cart]");
            if (!button) return;
            button.classList.remove("ed-cart-tap");
            void button.offsetWidth;
            button.classList.add("ed-cart-tap");
            window.setTimeout(function () { button.classList.remove("ed-cart-tap"); }, 380);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start, { once: true });
    } else {
        start();
    }
})();
