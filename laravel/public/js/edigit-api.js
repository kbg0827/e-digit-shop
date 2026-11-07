(function () {
    "use strict";

    function parseResponse(response) {
        return response.text().then(function (text) {
            var data = {};

            if (text) {
                try {
                    data = JSON.parse(text);
                } catch (error) {
                    throw new Error("Réponse serveur invalide. Réessayez plus tard.");
                }
            }
            if (!data || typeof data !== "object" || Array.isArray(data)) {
                throw new Error("Réponse serveur invalide. Réessayez plus tard.");
            }

            if (!response.ok) {
                var message = data.message || "Erreur serveur";
                var apiError = new Error(message);
                apiError.status = response.status;
                apiError.data = data;
                throw apiError;
            }

            return data;
        });
    }

    function request(path, options) {
        if (window.location.protocol === "file:") {
            return Promise.reject(new Error("Le service est inaccessible depuis un fichier local. Ouvrez le site depuis son adresse web."));
        }

        if (typeof path !== "string" || !/^\/api\/[A-Za-z0-9_/%-]+$/.test(path)) {
            return Promise.reject(new Error("Adresse de service invalide."));
        }
        var targetUrl = new URL("." + path, document.baseURI);
        var target = targetUrl.pathname;
        if (targetUrl.origin !== window.location.origin || target.indexOf(new URL("./api/", document.baseURI).pathname) !== 0 ||
                /%(?:2f|5c)/i.test(path)) return Promise.reject(new Error("Adresse de service invalide."));

        var settings = Object.assign({
            credentials: "same-origin",
            cache: "no-store",
            headers: {}
        }, options || {});
        settings.credentials = "same-origin";
        settings.cache = "no-store";
        settings.redirect = "error";

        if (!["GET", "HEAD", "OPTIONS"].includes(String(settings.method || "GET").toUpperCase())) {
            var cookie = document.cookie.split("; ").find(function (entry) {
                return entry.indexOf("XSRF-TOKEN=") === 0;
            });
            var token = "";
            if (cookie) {
                try {
                    token = decodeURIComponent(cookie.slice("XSRF-TOKEN=".length));
                } catch (error) {
                    token = "";
                }
            }
            var meta = document.querySelector('meta[name="csrf-token"]');
            settings.headers = Object.assign({}, settings.headers);
            if (token) {
                settings.headers["X-XSRF-TOKEN"] = token;
            } else if (meta && meta.content) {
                settings.headers["X-CSRF-TOKEN"] = meta.content;
            }
        }

        if (settings.body && !(settings.body instanceof FormData)) {
            settings.headers = Object.assign({}, settings.headers, {
                "Content-Type": "application/json"
            });
            settings.body = JSON.stringify(settings.body);
        }

        return fetch(target, settings).then(parseResponse).catch(function (error) {
            if (error && error.message === "Failed to fetch") {
                throw new Error("Le service est temporairement indisponible. Réessayez dans quelques instants.");
            }
            throw error;
        });
    }

    window.EDIGIT_API = {
        request: request,
        isAvailable: function () {
            return window.location.protocol !== "file:" && typeof window.fetch === "function";
        },
        catalog: function () {
            return request("/api/catalog");
        },
        favorites: {
            list: function () {
                return request("/api/favorites");
            },
            add: function (productId) {
                return request("/api/favorites", {
                    method: "POST",
                    body: { productId: productId }
                });
            },
            remove: function (productId) {
                return request("/api/favorites/" + encodeURIComponent(productId), {
                    method: "DELETE"
                });
            }
        },
        createOrder: function (payload) {
            return request("/api/orders", {
                method: "POST",
                body: payload
            });
        },
        testimonials: function () {
            return request("/api/testimonials");
        },
        submitTestimonial: function (payload) {
            return request("/api/testimonials", {
                method: "POST",
                body: payload
            });
        },
        submitFormation: function (payload) {
            return request("/api/formation/inscription", {
                method: "POST",
                body: payload
            });
        },
        submitConsultation: function (payload) {
            return request("/api/consultation/demande", {
                method: "POST",
                body: payload
            });
        },
        account: {
            me: function () {
                return request("/api/account");
            },
            login: function (payload) {
                return request("/api/auth/login", {
                    method: "POST",
                    body: payload
                });
            },
            register: function (payload) {
                return request("/api/auth/register", {
                    method: "POST",
                    body: payload
                });
            },
            update: function (payload) {
                return request("/api/account", {
                    method: "PUT",
                    body: payload
                });
            },
            logout: function () {
                return request("/api/auth/logout", {
                    method: "POST"
                });
            }
        },
        admin: {
            status: function () {
                return request("/api/admin/status");
            },
            session: function () {
                return request("/api/admin/session");
            },
            login: function (credentials) {
                var payload = typeof credentials === "string" ? { passcode: credentials } : credentials;
                return request("/api/admin/login", {
                    method: "POST",
                    body: payload || {}
                });
            },
            register: function (payload) {
                return request("/api/admin/register", {
                    method: "POST",
                    body: payload
                });
            },
            logout: function () {
                return request("/api/admin/logout", {
                    method: "POST"
                });
            },
            catalog: function () {
                return request("/api/admin/catalog");
            },
            saveProduct: function (product, originalId) {
                return request(originalId ? "/api/admin/products/" + encodeURIComponent(originalId) : "/api/admin/products", {
                    method: originalId ? "PUT" : "POST",
                    body: product
                });
            },
            deleteProduct: function (id) {
                return request("/api/admin/products/" + encodeURIComponent(id), {
                    method: "DELETE"
                });
            },
            resetProducts: function () {
                return request("/api/admin/products/reset", {
                    method: "POST"
                });
            },
            saveDeliveryRate: function (rate) {
                return request("/api/admin/delivery-rates/" + encodeURIComponent(rate.id), {method: "PUT", body: rate});
            },
            saveDiscount: function (discount, originalCode) {
                return request(originalCode ? "/api/admin/discounts/" + encodeURIComponent(originalCode) : "/api/admin/discounts", {
                    method: originalCode ? "PUT" : "POST",
                    body: discount
                });
            },
            deleteDiscount: function (code) {
                return request("/api/admin/discounts/" + encodeURIComponent(code), {
                    method: "DELETE"
                });
            },
            fetchFormationRequests: function () {
                return request("/api/admin/formation-inscriptions");
            },
            deleteFormationRequest: function (id) {
                return request("/api/admin/formation-inscriptions/" + encodeURIComponent(id), {
                    method: "DELETE"
                });
            },
            fetchConsultations: function () {
                return request("/api/admin/consultations");
            },
            deleteConsultation: function (id) {
                return request("/api/admin/consultations/" + encodeURIComponent(id), {
                    method: "DELETE"
                });
            },
            fetchOrders: function () {
                return request("/api/admin/orders");
            },
            updateOrderStatus: function (id, status) {
                return request("/api/admin/orders/" + encodeURIComponent(id) + "/status", {
                    method: "PUT",
                    body: typeof status === "string" ? { status: status } : status
                });
            },
            adjustStock: function (id, quantity, reason) {
                return request("/api/admin/products/" + encodeURIComponent(id) + "/stock-adjustments", {
                    method: "POST",
                    body: { quantity: quantity, reason: reason }
                });
            },
            stockMovements: function (id) {
                return request("/api/admin/products/" + encodeURIComponent(id) + "/stock-movements");
            },
            fetchTestimonials: function () {
                return request("/api/admin/testimonials");
            },
            updateTestimonial: function (id, payload) {
                return request("/api/admin/testimonials/" + encodeURIComponent(id), {
                    method: "PUT",
                    body: payload
                });
            },
            deleteTestimonial: function (id) {
                return request("/api/admin/testimonials/" + encodeURIComponent(id), {
                    method: "DELETE"
                });
            },
            importCatalog: function (payload) {
                return request("/api/admin/import", {
                    method: "POST",
                    body: payload
                });
            }
        }
    };
})();
