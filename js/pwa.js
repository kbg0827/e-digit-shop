(function () {
    "use strict";
    if (!("serviceWorker" in navigator) || !window.isSecureContext) return;
    var script = document.currentScript;
    if (!script || !script.src) return;
    var worker = new URL("../service-worker.js", script.src);
    window.addEventListener("load", function () {
        navigator.serviceWorker.register(worker.href, {scope: new URL("./", worker).pathname})
            .catch(function () { /* The shop remains usable without offline assets. */ });
    });
})();
