(function () {
    "use strict";

    var sessionKey = "edigit_admin_unlocked";
    var api = window.EDIGIT_API;
    var categories = window.BZZWORLD_CATEGORIES || [];
    var markets = window.BZZWORLD_MARKETS || [];
    var baseProducts = window.BZZWORLD_PRODUCTS || [];
    var products = [];
    var catalogPromotionCountries = {};
    var discounts = [];
    var deliveryRates = [];
    var wellnessPrograms = [];
    var formationRequests = [];
    var consultations = [];
    var orders = [];
    var orderStatuses = {};
    var testimonials = [];
    var search = "";

    var catalogLoaded = false;
    var requestsLoaded = false;
    var stockFilter = "all";
    var maintenanceEnabled = null;

    function renderMaintenance(enabled) {
        maintenanceEnabled = enabled;
        var button = qs("#admin-maintenance-toggle");
        button.setAttribute("aria-checked", String(enabled));
        button.disabled = false;
        button.title = enabled ? "Désactiver la maintenance et rouvrir la boutique" : "Activer le mode maintenance";
        setText("#admin-maintenance-state", enabled ? "Maintenance active" : "Site en ligne");
        var notice = qs("#admin-maintenance-notice");
        notice.hidden = !enabled;
        notice.textContent = enabled ? "Mode maintenance actif : les visiteurs voient une page d’attente et ne peuvent pas passer commande. Votre administration reste accessible. Utilisez le bouton en haut pour rouvrir la boutique." : "";
    }

    function refreshMaintenance() {
        var button = qs("#admin-maintenance-toggle");
        if (!button) return Promise.resolve();
        button.disabled = true;
        return api.request("/api/admin/maintenance").then(function (data) {
            if (typeof data.enabled !== "boolean") throw new Error("État de maintenance indisponible.");
            renderMaintenance(data.enabled);
        }).catch(function () {
            maintenanceEnabled = null;
            setText("#admin-maintenance-state", "État du site indisponible");
            var notice = qs("#admin-maintenance-notice");
            notice.hidden = false;
            notice.textContent = "Impossible de vérifier le mode maintenance. Actualisez la page pour réessayer.";
        });
    }

    function toggleMaintenance() {
        if (maintenanceEnabled === null) return;
        var enabled = !maintenanceEnabled;
        var message = enabled
            ? "Activer le mode maintenance ? Les visiteurs verront une page d’attente. Les nouvelles commandes et les formulaires seront suspendus. Votre accès administrateur restera disponible."
            : "Désactiver le mode maintenance et rouvrir la boutique aux visiteurs ?";
        if (!confirm(message)) return;
        var button = qs("#admin-maintenance-toggle");
        button.disabled = true;
        setText("#admin-maintenance-state", "Enregistrement…");
        api.request("/api/admin/maintenance", { method: "PUT", body: { enabled: enabled, expectedEnabled: maintenanceEnabled } }).then(function (data) {
            if (typeof data.enabled !== "boolean") throw new Error("Réponse du serveur invalide. Vérifiez le mode maintenance avant de réessayer.");
            renderMaintenance(data.enabled);
            if (!data.enabled) {
                var notice = qs("#admin-maintenance-notice");
                notice.hidden = false;
                notice.textContent = "La boutique est en ligne. Les visiteurs peuvent à nouveau consulter les produits et passer commande.";
            }
        }).catch(function (error) {
            return refreshMaintenance().then(function () {
                var notice = qs("#admin-maintenance-notice");
                var state = maintenanceEnabled === null ? "État du site inconnu." : maintenanceEnabled ? "La maintenance reste active." : "La boutique reste en ligne.";
                notice.hidden = false;
                notice.textContent = (error.message || "Impossible de modifier le mode maintenance.") + " " + state;
            });
        });
    }

    function setText(selector, value) {
        var element = qs(selector);
        if (element) element.textContent = value;
    }

    function isLowStock(product) {
        var threshold = typeof product.lowStockThreshold === "number" ? product.lowStockThreshold : 0;
        return product.active !== false && typeof product.quantity === "number" && product.quantity <= threshold;
    }

    function showDashboardError(error) {
        var notice = qs("#admin-dashboard-error");
        notice.textContent = error.message || "Certaines données n’ont pas pu être chargées. Actualisez la page pour réessayer.";
        notice.hidden = false;
    }

    function showAdminView(view, focus) {
        var views = ["overview", "orders", "products", "delivery", "discounts", "wellness-programs", "formations", "consultations", "testimonials", "analytics"];
        if (views.indexOf(view) === -1) view = "overview";
        document.querySelectorAll("[data-admin-view]").forEach(function (panel) {
            panel.hidden = panel.getAttribute("data-admin-view") !== view;
        });
        document.querySelectorAll("#admin-navigation [data-admin-nav]").forEach(function (link) {
            if (link.getAttribute("data-admin-nav") === view) link.setAttribute("aria-current", "page");
            else link.removeAttribute("aria-current");
        });
        var activeLink = qs('#admin-navigation [data-admin-nav="' + view + '"] span');
        setText("#admin-view-title", activeLink.textContent);
        document.title = activeLink.textContent + " | Admin E-Digit Shop";
        if (focus) {
            if (location.hash !== "#" + view) history.pushState(null, "", "#" + view);
            qs("#admin-view-title").focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: "instant" });
        }
    }

    function openProductEditor() {
        showAdminView("products", true);
        qs("#product-form").hidden = false;
        qs("#product-form").scrollIntoView({ block: "start", behavior: "instant" });
        qs("#product-name").focus({ preventScroll: true });
    }

    function wireDashboard() {
        if (qs("#admin-maintenance-toggle")) qs("#admin-maintenance-toggle").addEventListener("click", toggleMaintenance);
        qs("#product-form").hidden = true;
        var closeEditor = document.createElement("button");
        closeEditor.type = "button";
        closeEditor.textContent = "Fermer l’éditeur";
        closeEditor.addEventListener("click", function () {
            qs("#product-form").hidden = true;
            qs('[data-admin-view="products"] [data-admin-create]').focus();
        });
        qs(".bzz-admin-form-head").appendChild(closeEditor);
        qs("#admin-dashboard").addEventListener("click", function (event) {
            var link = event.target.closest("[data-admin-nav]");
            if (link) {
                event.preventDefault();
                showAdminView(link.getAttribute("data-admin-nav"), true);
            }
            if (event.target.closest("[data-admin-create]")) {
                resetForm();
                openProductEditor();
            }
            if (event.target.closest("[data-wellness-program-create]")) {
                resetWellnessProgramForm();
                openWellnessProgramEditor();
            }
            var wellnessEdit = event.target.closest("[data-wellness-program-edit]");
            if (wellnessEdit) {
                var wellnessProgram = wellnessPrograms.find(function (item) { return String(item.id) === wellnessEdit.getAttribute("data-wellness-program-edit"); });
                if (wellnessProgram) fillWellnessProgramForm(wellnessProgram);
            }
            var edit = event.target.closest("[data-admin-featured-edit]");
            if (edit) {
                var product = products.find(function (item) { return item.id === edit.getAttribute("data-admin-featured-edit"); });
                if (product) fillForm(product);
            }
            if (event.target.closest("[data-admin-stock]")) {
                event.preventDefault();
                stockFilter = "low";
                search = "";
                qs("#admin-search").value = "";
                qs("#admin-stock-filter").value = stockFilter;
                renderProducts();
                showAdminView("products", true);
            }
        });
        qs("#admin-stock-filter").addEventListener("change", function () {
            stockFilter = this.value;
            renderProducts();
        });
        qs("#admin-global-search-form").addEventListener("submit", function (event) {
            event.preventDefault();
            search = qs("#admin-global-search").value.trim();
            qs("#admin-search").value = search;
            stockFilter = "all";
            qs("#admin-stock-filter").value = "all";
            renderProducts();
            showAdminView("products", true);
            qs("#admin-search").focus({ preventScroll: true });
        });
        window.addEventListener("hashchange", function () { showAdminView(location.hash.slice(1)); });
        window.addEventListener("popstate", function () { showAdminView(location.hash.slice(1)); });
    }

    function parseProgramLines(value) {
        return value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean);
    }

    function parseProgramSchedule(value) {
        return parseProgramLines(value).map(function (line, index) {
            var separator = line.indexOf("|");
            return separator === -1
                ? { title: "Étape " + (index + 1), description: line }
                : { title: line.slice(0, separator).trim(), description: line.slice(separator + 1).trim() };
        });
    }

    function parseProgramGallery(value) {
        return parseProgramLines(value).map(function (line) {
            var separator = line.indexOf("|");
            return {
                image: (separator === -1 ? line : line.slice(0, separator)).trim(),
                alt: separator === -1 ? "Visuel du programme" : line.slice(separator + 1).trim()
            };
        });
    }

    function wellnessProgramPayload() {
        return {
            name: qs("#wellness-program-name").value.trim(),
            slug: qs("#wellness-program-slug").value.trim(),
            duration: qs("#wellness-program-duration").value.trim(),
            summary: qs("#wellness-program-description").value.trim(),
            description: qs("#wellness-program-presentation").value.trim(),
            objectives: parseProgramLines(qs("#wellness-program-objectives").value),
            benefits: parseProgramLines(qs("#wellness-program-benefits").value),
            schedule: parseProgramSchedule(qs("#wellness-program-steps").value),
            recommendations: parseProgramLines(qs("#wellness-program-recommendations").value),
            supportProducts: parseProgramLines(qs("#wellness-program-products").value),
            image: qs("#wellness-program-image").value.trim(),
            imageAlt: qs("#wellness-program-image-alt").value.trim(),
            gallery: parseProgramGallery(qs("#wellness-program-gallery").value),
            published: qs("#wellness-program-published").checked,
            sortOrder: Number(qs("#wellness-program-order").value)
        };
    }

    function renderWellnessPrograms() {
        var container = qs("#admin-wellness-programs");
        if (!container) return;
        if (!wellnessPrograms.length) {
            container.textContent = "Aucun programme. Utilisez « Nouveau » pour en créer un.";
            return;
        }
        container.innerHTML = wellnessPrograms.map(function (program) {
            var status = program.published ? "Publié" : "Brouillon";
            return '<article class="admin-wellness-program">' +
                (program.image ? '<img src="' + escapeHtml(program.image.charAt(0) === "/" ? program.image : "/" + program.image) + '" alt="" loading="lazy">' : '<div class="admin-wellness-program__placeholder" aria-hidden="true">Image à ajouter</div>') +
                '<div class="admin-wellness-program__content"><h3>' + escapeHtml(program.name) + '</h3>' +
                '<p>' + escapeHtml(program.duration) + ' · ' + escapeHtml(status) + '</p>' +
                '<p><code>/programme-bien-etre/' + escapeHtml(program.slug) + '</code></p>' +
                '<button type="button" data-wellness-program-edit="' + escapeHtml(program.id) + '">Modifier</button></div></article>';
        }).join("");
    }

    function refreshWellnessPrograms() {
        setText("#admin-wellness-program-status", "Chargement des programmes…");
        return api.request("/api/admin/wellness-programs").then(function (data) {
            wellnessPrograms = Array.isArray(data.programs) ? data.programs : [];
            renderWellnessPrograms();
            setText("#admin-wellness-program-status", wellnessPrograms.length + (wellnessPrograms.length === 1 ? " programme chargé." : " programmes chargés."));
            return wellnessPrograms;
        }).catch(function (error) {
            setText("#admin-wellness-programs", error.message || "Impossible de charger les programmes. Réessayez.");
            setText("#admin-wellness-program-status", "Le chargement des programmes a échoué.");
            throw error;
        });
    }

    function resetWellnessProgramForm() {
        var form = qs("#wellness-program-form");
        if (!form) return;
        form.reset();
        qs("#wellness-program-id").value = "";
        qs("#wellness-program-slug").readOnly = false;
        qs("#wellness-program-slug").dataset.edited = "";
        qs("#wellness-program-order").value = "0";
        qs("#wellness-program-form-title").textContent = "Nouveau programme";
        setText("#wellness-program-feedback", "");
    }

    function openWellnessProgramEditor() {
        showAdminView("wellness-programs", true);
        qs("#wellness-program-name").focus({ preventScroll: true });
        qs("#wellness-program-form").scrollIntoView({ block: "start", behavior: "instant" });
    }

    function fillWellnessProgramForm(program) {
        qs("#wellness-program-id").value = program.id;
        qs("#wellness-program-name").value = program.name || "";
        qs("#wellness-program-slug").value = program.slug || "";
        qs("#wellness-program-slug").readOnly = true;
        qs("#wellness-program-duration").value = program.duration || "";
        qs("#wellness-program-description").value = program.summary || "";
        qs("#wellness-program-presentation").value = program.description || "";
        qs("#wellness-program-objectives").value = (program.objectives || []).join("\n");
        qs("#wellness-program-benefits").value = (program.benefits || []).join("\n");
        qs("#wellness-program-steps").value = (program.schedule || []).map(function (step) { return step.title + " | " + step.description; }).join("\n");
        qs("#wellness-program-recommendations").value = (program.recommendations || []).join("\n");
        qs("#wellness-program-products").value = (program.supportProducts || []).join("\n");
        qs("#wellness-program-image").value = program.image || "";
        qs("#wellness-program-image-alt").value = program.imageAlt || "";
        qs("#wellness-program-gallery").value = (program.gallery || []).map(function (visual) { return visual.image + " | " + visual.alt; }).join("\n");
        qs("#wellness-program-order").value = program.sort_order || program.sortOrder || 0;
        qs("#wellness-program-published").checked = !!program.published;
        qs("#wellness-program-form-title").textContent = "Modifier " + program.name;
        setText("#wellness-program-feedback", "");
        openWellnessProgramEditor();
    }

    function saveWellnessProgram(event) {
        event.preventDefault();
        var form = qs("#wellness-program-form");
        var button = form.querySelector('[type="submit"]');
        var id = qs("#wellness-program-id").value;
        var payload = wellnessProgramPayload();
        var publishAfterUpload = payload.published;
        var imageFile = qs("#wellness-program-image-file").files[0];
        var savedSuccessfully = false;
        if (!api || !api.request) {
            setText("#wellness-program-feedback", "Le service est temporairement indisponible. Réessayez dans quelques instants.");
            return;
        }
        button.disabled = true;
        setText("#wellness-program-feedback", "Enregistrement…");

        if (imageFile && !payload.image) payload.published = false;
        var save = id
            ? api.request("/api/admin/wellness-programs/" + encodeURIComponent(id), { method: "PUT", body: payload })
            : api.request("/api/admin/wellness-programs", { method: "POST", body: payload });

        save.then(function (data) {
            var saved = data.program;
            qs("#wellness-program-id").value = saved.id;
            qs("#wellness-program-slug").readOnly = true;
            qs("#wellness-program-form-title").textContent = "Modifier " + saved.name;
            if (!imageFile) return saved;
            var upload = new FormData();
            upload.append("image", imageFile);
            return api.request("/api/admin/wellness-programs/" + encodeURIComponent(saved.id) + "/image", { method: "POST", body: upload }).then(function (imageData) {
                if (!publishAfterUpload) return imageData.program;
                var completedPayload = wellnessProgramPayload();
                completedPayload.image = imageData.program.image;
                return api.request("/api/admin/wellness-programs/" + encodeURIComponent(saved.id), { method: "PUT", body: completedPayload }).then(function (updated) {
                    return updated.program;
                });
            });
        }).then(function () {
            savedSuccessfully = true;
            resetWellnessProgramForm();
            setText("#wellness-program-feedback", "Programme enregistré.");
            return refreshWellnessPrograms().catch(function (error) {
                setText("#wellness-program-feedback", "Programme enregistré, mais la liste n’a pas pu être actualisée : " + (error.message || "réessayez."));
            });
        }).catch(function (error) {
            setText("#wellness-program-feedback", error.message || "Le programme n’a pas pu être enregistré.");
        }).finally(function () {
            button.disabled = false;
            if (savedSuccessfully) qs("#wellness-program-name").focus({ preventScroll: true });
        });
    }

    function wireWellnessPrograms() {
        var form = qs("#wellness-program-form");
        if (!form) return;
        qs("#wellness-program-reset").addEventListener("click", resetWellnessProgramForm);
        form.addEventListener("submit", saveWellnessProgram);
        qs("#wellness-program-name").addEventListener("input", function () {
            var slug = qs("#wellness-program-slug");
            if (!qs("#wellness-program-id").value && !slug.dataset.edited) slug.value = slugify(this.value);
        });
        qs("#wellness-program-slug").addEventListener("input", function () {
            this.dataset.edited = "true";
        });
    }

    function renderOverview() {
        if (catalogLoaded) {
            var visible = products.filter(function (product) { return product.active; }).slice(0, 4);
            qs("#admin-featured-products").innerHTML = visible.length ? visible.map(function (product) {
                return '<article class="admin-featured-product"><div class="admin-featured-image">' + productImage(product) + '</div>' +
                    '<h3>' + escapeHtml(product.name) + '</h3><p>' + escapeHtml(categoryLabel(product.category)) + '</p>' +
                    '<div><strong>' + escapeHtml(product.price === null ? product.priceLabel : product.price.toLocaleString("fr-FR") + " USD") + '</strong>' +
                    '<button type="button" data-admin-featured-edit="' + escapeHtml(product.id) + '">Gérer <i class="fa fa-angle-right" aria-hidden="true"></i></button></div></article>';
            }).join("") : '<div class="bzz-admin-empty">Aucun produit visible. Ajoutez votre premier produit pour commencer.</div>';
        }
        if (!requestsLoaded) return;
        var paidOrders = orders.filter(function (order) { return order.paymentReceipt && order.paymentReceipt.currency === "USD"; });
        var revenue = paidOrders.reduce(function (sum, order) { return sum + (Number(order.paymentReceipt.amount) || 0); }, 0);
        setText("#admin-revenue", revenue.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        var recent = orders.slice().sort(function (a, b) { return String(b.createdAt || "").localeCompare(String(a.createdAt || "")); }).slice(0, 5);
        qs("#admin-recent-orders").innerHTML = recent.length ? '<table class="admin-orders-table"><thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col">Montant</th><th scope="col">Statut</th></tr></thead><tbody>' + recent.map(function (order) {
            var customer = order.customer || {};
            var statusClass = ["annulee", "livree"].indexOf(order.status) !== -1 ? " admin-status--" + order.status : "";
            return '<tr><td><a href="#orders" data-admin-nav="orders">' + escapeHtml(order.number || "#" + order.id) + '</a></td><td>' +
                escapeHtml([customer.firstName, customer.lastName].filter(Boolean).join(" ") || "Client") + '</td><td>' + escapeHtml(String(order.createdAt || "").slice(0, 10)) + '</td><td>' +
                escapeHtml(Number(order.total || 0).toLocaleString("fr-FR") + " USD") + '</td><td><span class="admin-status' + statusClass + '">' + escapeHtml(orderStatuses[order.status] || order.status) + '</span></td></tr>';
        }).join("") + '</tbody></table>' : '<div class="bzz-admin-empty">Aucune commande pour le moment. Vos prochaines commandes apparaîtront ici.</div>';
    }

    function renderAudienceChart(data) {
        setText("#admin-views-total", Number(data.total || 0).toLocaleString("fr-FR"));
        setText("#admin-chart-total", Number(data.total || 0).toLocaleString("fr-FR"));
        setText("#admin-chart-today", Number(data.today || 0).toLocaleString("fr-FR"));
        var daily = Array.isArray(data.daily) ? data.daily : [];
        if (!daily.length) {
            setText("#admin-audience-chart", "Aucune donnée d’audience disponible sur cette période.");
            return;
        }
        var maximum = Math.max.apply(null, daily.map(function (row) { return Number(row.views) || 0; }));
        var top = Math.max(4, Math.ceil(maximum / 4) * 4);
        var left = 45, right = 585, bottom = 173;
        var points = daily.map(function (row, index) {
            return [left + index / Math.max(1, daily.length - 1) * (right - left), bottom - (Number(row.views) || 0) / top * 145];
        });
        var line = points.map(function (point, index) { return (index ? "L" : "M") + point[0].toFixed(2) + "," + point[1].toFixed(2); }).join(" ");
        var grid = [0,1,2,3,4].map(function (step) {
            var y = bottom - step * 145 / 4;
            return '<line x1="45" x2="585" y1="' + y + '" y2="' + y + '" stroke="#eaf0f6" stroke-dasharray="3 5"/><text x="34" y="' + (y + 4) + '" text-anchor="end">' + (top * step / 4) + '</text>';
        }).join("");
        var labels = [0, Math.floor((daily.length - 1) / 2), daily.length - 1].filter(function (index, position, all) { return all.indexOf(index) === position; }).map(function (index) {
            var label = String(daily[index].date).slice(5).split("-").reverse().join("/");
            return '<text x="' + points[index][0] + '" y="198" text-anchor="' + (index === 0 ? "start" : index === daily.length - 1 ? "end" : "middle") + '">' + escapeHtml(label) + '</text>';
        }).join("");
        qs("#admin-audience-chart").innerHTML = '<svg viewBox="0 0 610 210" role="img" aria-labelledby="admin-chart-title"><title id="admin-chart-title">Pages vues par jour sur les 30 derniers jours, en UTC. ' + Number(data.total || 0) + ' vues au total. Le tableau détaillé est disponible dans Audience du site.</title><defs><linearGradient id="admin-chart-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#26a7f0" stop-opacity="0.25"/><stop offset="100%" stop-color="#26a7f0" stop-opacity="0.02"/></linearGradient></defs>' + grid + '<path d="' + line + ' L' + right + ',' + bottom + ' L' + left + ',' + bottom + ' Z" fill="url(#admin-chart-fill)"/><path d="' + line + '" fill="none" stroke="#1689dc" stroke-width="2.5" stroke-linejoin="round"/>' + labels + (maximum === 0 ? '<text x="310" y="94" text-anchor="middle" class="admin-chart-zero">Aucune page vue sur cette période</text>' : '') + '</svg>';
    }

    function refreshAnalytics() {
        var panel = qs("#admin-analytics");
        if (!panel) return;
        var button = qs("#admin-analytics-refresh");
        button.disabled = true;
        panel.textContent = "Chargement des statistiques…";
        return api.request("/api/admin/analytics").then(function (data) {
            renderAudienceChart(data);
            panel.innerHTML = '<p><strong>' + Number(data.total || 0) + '</strong> pages vues sur 30 jours · <strong>' + Number(data.today || 0) + '</strong> aujourd’hui (UTC)</p>' +
                '<table><caption>Rubriques consultées sur 30 jours</caption><thead><tr><th scope="col">Rubrique</th><th scope="col">Pages vues</th></tr></thead><tbody>' +
                (data.pages || []).map(function (row) { return '<tr><th scope="row">' + escapeHtml(row.label) + '</th><td>' + Number(row.views) + '</td></tr>'; }).join('') + '</tbody></table>' +
                '<details><summary>Vues par jour</summary><table><thead><tr><th scope="col">Date (UTC)</th><th scope="col">Vues</th></tr></thead><tbody>' +
                (data.daily || []).map(function (row) { return '<tr><th scope="row">' + escapeHtml(row.date) + '</th><td>' + Number(row.views) + '</td></tr>'; }).join('') + '</tbody></table></details>';
        }).catch(function (error) {
            panel.textContent = error.message || "Statistiques indisponibles.";
            setText("#admin-audience-chart", "Audience indisponible. Réessayez dans la rubrique Audience du site.");
            ["#admin-views-total", "#admin-chart-total", "#admin-chart-today"].forEach(function (selector) { setText(selector, "—"); });
        }).finally(function () { button.disabled = false; });
    }

    function renderStats() {
        if (catalogLoaded) {
            setText("#admin-total-products", products.length);
            setText("#admin-active-products", products.filter(function (product) { return product.active !== false; }).length);
            setText("#admin-stock-alerts", products.filter(isLowStock).length);
        }
        if (requestsLoaded) {
            setText("#admin-formation-count", formationRequests.length);
            setText("#admin-consultation-count", consultations.length);
            setText("#admin-order-count", orders.length);
            setText("#admin-testimonial-count", testimonials.length);
        }
        renderOverview();
    }

    function qs(selector) {
        return document.querySelector(selector);
    }

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function slugify(value) {
        return String(value || "produit")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-+|-+$/g, "") || "produit";
    }

    function safeLinkUrl(value) {
        var raw = String(value || "").trim();
        if (!raw || /[\u0000-\u0020\u007f\\]/.test(raw) || /^\/\//.test(raw)) return "";
        try {
            var parsed = new URL(raw, document.baseURI);
            var base = new URL(document.baseURI);
            if (parsed.username || parsed.password) return "";
            return parsed.protocol === "https:" || (parsed.protocol === "http:" && parsed.origin === base.origin) ? raw : "";
        } catch (error) { return ""; }
    }

    function safeImageUrl(value) {
        var raw = safeLinkUrl(value);
        if (!raw) return "";
        var parsed = new URL(raw, document.baseURI);
        var base = new URL(document.baseURI);
        return parsed.origin === base.origin && parsed.pathname.indexOf(new URL("img/", base).pathname) === 0 &&
            /\.(?:png|jpe?g|webp|gif|svg|ico)$/i.test(parsed.pathname) && !parsed.search && !parsed.hash ? raw : "";
    }

    function toOptionalNumber(value) {
        if (value === null || typeof value === "undefined" || value === "") {
            return null;
        }

        var number = Number(value);
        return Number.isFinite(number) ? number : null;
    }

    function normalizeCode(value) {
        return String(value || "")
            .trim()
            .toUpperCase()
            .replace(/\s+/g, "-");
    }

    function normalizePriceMap(prices) {
        var output = {};
        Object.keys(prices || {}).forEach(function (key) {
            var amount = toOptionalNumber(prices[key]);
            if (amount !== null) {
                output[key] = amount;
            }
        });
        return output;
    }

    function normalizeDiscount(discount) {
        var normalized = Object.assign({}, discount || {});
        normalized.code = normalizeCode(normalized.code);
        normalized.type = ["fixed", "gift"].indexOf(normalized.type) >= 0 ? normalized.type : "percent";
        normalized.rules = normalized.rules || {};
        normalized.value = Math.max(toOptionalNumber(normalized.value) || 0, 0);
        normalized.note = normalized.note || "";
        normalized.active = normalized.active !== false;
        return normalized;
    }

    function categoryLabel(id) {
        var category = categories.find(function (item) {
            return item.id === id;
        });
        return category ? category.label : id;
    }

    function normalizeProduct(product, index) {
        var normalized = Object.assign({}, product || {});
        normalized.id = normalized.id || slugify(normalized.name || ("produit-" + index));
        normalized.name = normalized.name || "Produit E-Digit";
        normalized.category = normalized.category || "nutrition";
        normalized.badge = normalized.badge || categoryLabel(normalized.category);
        normalized.price = toOptionalNumber(normalized.price);
        normalized.prices = normalizePriceMap(normalized.prices || normalized.priceByMarket);
        if (normalized.price !== null && typeof normalized.prices.rdc === "undefined") {
            normalized.prices.rdc = normalized.price;
        }
        normalized.priceLabel = normalized.price === null ? (normalized.priceLabel || "Sur devis") : "";
        normalized.bv = toOptionalNumber(normalized.bv);
        normalized.quantity = toOptionalNumber(normalized.quantity);
        normalized.lowStockThreshold = toOptionalNumber(normalized.lowStockThreshold);
        if (normalized.lowStockThreshold === null) normalized.lowStockThreshold = 5;
        normalized.stock = normalized.stock || "A confirmer";
        normalized.short = normalized.short || "";
        normalized.description = normalized.description || normalized.short || "";
        normalized.highlights = Array.isArray(normalized.highlights) ? normalized.highlights : [];
        normalized.image = safeImageUrl(normalized.image);
        normalized.sourceUrl = safeLinkUrl(normalized.sourceUrl);
        normalized.active = normalized.active !== false;
        return normalized;
    }

    function applyAdminCatalog(payload) {
        catalogLoaded = true;
        categories = Array.isArray(payload.categories) ? payload.categories : categories;
        markets = Array.isArray(payload.markets) ? payload.markets : markets;
        baseProducts = Array.isArray(payload.products) ? payload.products : baseProducts;
        products = (payload.products || []).map(normalizeProduct);
        discounts = (payload.discounts || []).map(normalizeDiscount);
        catalogPromotionCountries = payload.promotionCountries || {};
        deliveryRates = payload.deliveryRates || [];
        renderDeliveryRates();
        renderCategories();
        renderStats();
        renderProducts();
        renderDiscounts();
    }

    function refreshAdminCatalog() {
        if (!api || !api.admin) {
            return Promise.reject(new Error("Le service est temporairement indisponible. Réessayez dans quelques instants."));
        }

        return api.admin.catalog().then(function (payload) {
            applyAdminCatalog(payload);
            return payload;
        }).catch(function (error) {
            qs("#admin-login-error").textContent = error.message || "Impossible de charger le catalogue.";
            throw error;
        });
    }

    function stockLabel(product) {
        if (typeof product.quantity === "number") {
            if (product.quantity <= 0) {
                return "Rupture";
            }
            if (product.quantity <= product.lowStockThreshold) return product.quantity + " en stock · stock faible";
            if ((product.stock || "").toLowerCase() === "en stock") return product.quantity + " en stock";
        }
        return product.stock || "A confirmer";
    }

    function formatPrice(product) {
        var priceCount = Object.keys(product.prices || {}).length;
        var suffix = priceCount > 1 ? " | " + priceCount + " tarifs pays" : "";

        if (typeof product.price === "number") {
            return product.price + " USD" + suffix;
        }
        return (product.priceLabel || "Sur devis") + suffix;
    }

    function unlock() {
        qs("#admin-login").hidden = true;
        qs("#admin-dashboard").hidden = false;
        resetForm();
        resetDiscountForm();
        qs("#admin-dashboard-error").hidden = true;
        showAdminView(location.hash.slice(1));
        refreshMaintenance();
        refreshAdminCatalog().catch(function (error) {
            ["#admin-featured-products", "#admin-products", "#admin-discounts"].forEach(function (selector) { setText(selector, "Catalogue indisponible. Actualisez la page pour réessayer."); });
            showDashboardError(error);
        });
        refreshAdminRequests().catch(function (error) {
            ["#admin-recent-orders", "#admin-orders", "#admin-formation-requests", "#admin-consultations", "#admin-testimonials"].forEach(function (selector) { setText(selector, "Données indisponibles. Actualisez la page pour réessayer."); });
            showDashboardError(error);
        });
        refreshWellnessPrograms().catch(showDashboardError);
        refreshAnalytics();
    }

    function lock() {
        var finish = function () {
            try { sessionStorage.removeItem(sessionKey); } catch (error) {}
            catalogLoaded = false;
            maintenanceEnabled = null;
            qs("#admin-maintenance-toggle").disabled = true;
            qs("#admin-maintenance-notice").hidden = true;
            requestsLoaded = false;
            products = [];
            discounts = [];
            wellnessPrograms = [];
            resetWellnessProgramForm();
            stockFilter = "all";
            search = "";
            qs("#admin-search").value = "";
            qs("#admin-stock-filter").value = "all";
            qs("#product-form").hidden = true;
            ["#admin-total-products", "#admin-active-products", "#admin-stock-alerts", "#admin-formation-count", "#admin-consultation-count", "#admin-order-count", "#admin-testimonial-count", "#admin-revenue", "#admin-views-total", "#admin-chart-total", "#admin-chart-today"].forEach(function (selector) { setText(selector, "—"); });
            ["#admin-products", "#admin-discounts", "#admin-featured-products", "#admin-recent-orders", "#admin-audience-chart", "#admin-wellness-programs"].forEach(function (selector) { setText(selector, ""); });
            formationRequests = [];
            consultations = [];
            orders = [];
            testimonials = [];
            ["#admin-formation-requests", "#admin-consultations", "#admin-orders", "#admin-testimonials", "#admin-analytics"].forEach(function (selector) {
                var panel = qs(selector);
                if (panel) panel.textContent = "";
            });
            qs("#admin-login").hidden = false;
            qs("#admin-dashboard").hidden = true;
            if (qs("#admin-email")) {
                qs("#admin-email").value = "";
            }
            if (qs("#admin-password")) {
                qs("#admin-password").value = "";
            }
            if (qs("#admin-passcode")) {
                qs("#admin-passcode").value = "";
            }
            updateAdminEntryMode();
        };

        if (api && api.admin) {
            api.admin.logout().finally(finish);
        } else {
            finish();
        }
    }

    function renderCategories() {
        var select = qs("#product-category");
        if (!select) {
            return;
        }
        select.innerHTML = categories.map(function (category) {
            return '<option value="' + escapeHtml(category.id) + '">' + escapeHtml(category.label) + '</option>';
        }).join("");
    }

    function productImage(product) {
        var source = safeImageUrl(product.image);
        if (source) {
            return '<img src="' + escapeHtml(source) + '" alt="' + escapeHtml(product.name) + '" data-admin-image>';
        }
        return '<span>' + escapeHtml(product.name.charAt(0)) + '</span>';
    }

    function renderProducts() {
        var target = qs("#admin-products");
        var query = search.toLowerCase();
        var list = products.filter(function (product) {
            var haystack = [product.name, product.category, product.short, product.stock].join(" ").toLowerCase();
            var matchesStock = stockFilter === "all" || (stockFilter === "low" && isLowStock(product)) ||
                (stockFilter === "active" && product.active) || (stockFilter === "hidden" && !product.active);
            return matchesStock && (!query || haystack.indexOf(query) !== -1);
        });

        if (!target) {
            return;
        }

        target.innerHTML = list.length ? list.map(function (product) {
            return '' +
                '<article class="bzz-admin-product' + (product.active ? "" : " is-hidden") + '">' +
                    '<div class="bzz-admin-product-media">' + productImage(product) + '</div>' +
                    '<div class="bzz-admin-product-main">' +
                        '<h3>' + escapeHtml(product.name) + '</h3>' +
                        '<p>' + escapeHtml(product.short || product.description || "Aucune description") + '</p>' +
                        '<div class="bzz-admin-product-meta">' +
                            '<span>' + escapeHtml(categoryLabel(product.category)) + '</span>' +
                            '<span>' + escapeHtml(formatPrice(product)) + '</span>' +
                            '<span>' + escapeHtml(product.bv === null ? "BV a confirmer" : product.bv + " BV") + '</span>' +
                            '<span>' + escapeHtml(stockLabel(product)) + '</span>' +
                            (product.active ? '<span>Visible</span>' : '<span>Masque</span>') +
                        '</div>' +
                        '<details class="bzz-admin-stock-panel"><summary>Gérer le stock</summary>' +
                            '<form class="bzz-admin-stock-form" data-stock-adjust="' + escapeHtml(product.id) + '">' +
                                '<label>Nouvelle quantité<input name="quantity" type="number" min="0" step="1" required value="' + escapeHtml(String(product.quantity === null ? 0 : product.quantity)) + '"></label>' +
                                '<label>Motif<input name="reason" type="text" minlength="3" maxlength="200" required placeholder="Réception, inventaire, correction..."></label>' +
                                '<button type="submit">Enregistrer</button>' +
                            '</form>' +
                            '<button type="button" data-load-stock-movements="' + escapeHtml(product.id) + '">Voir les mouvements</button>' +
                            '<div data-stock-movements="' + escapeHtml(product.id) + '" aria-live="polite"></div>' +
                        '</details>' +
                    '</div>' +
                    '<div class="bzz-admin-product-actions">' +
                        '<button type="button" data-edit="' + escapeHtml(product.id) + '">Modifier</button>' +
                        '<button type="button" data-duplicate="' + escapeHtml(product.id) + '">Dupliquer</button>' +
                        '<button type="button" data-toggle="' + escapeHtml(product.id) + '">' + (product.active ? "Masquer" : "Afficher") + '</button>' +
                        '<button type="button" data-delete="' + escapeHtml(product.id) + '">Supprimer</button>' +
                    '</div>' +
                '</article>';
        }).join("") : '<div class="bzz-admin-empty">Aucun produit trouve.</div>';
    }

    function loadStockMovements(productId, panel) {
        var target = panel && panel.querySelector("[data-stock-movements]");
        if (!target) return;
        target.textContent = "Chargement des mouvements...";
        api.admin.stockMovements(productId).then(function (payload) {
            var movements = Array.isArray(payload.movements) ? payload.movements : [];
            target.innerHTML = movements.length ? '<ol class="bzz-admin-stock-movements">' + movements.slice(0, 10).map(function (movement) {
                var before = movement.quantityBefore ?? movement.quantity_before ?? movement.before ?? "?";
                var after = movement.quantityAfter ?? movement.quantity_after ?? movement.after ?? movement.quantity ?? "?";
                var date = movement.createdAt || movement.created_at || movement.date || "";
                var reasonLabels = {
                    manual_adjustment: "Réception / correction",
                    order_reserved: "Réservation de commande",
                    order_cancelled: "Annulation de commande"
                };
                var reason = reasonLabels[movement.reason] || movement.reason || "Ajustement";
                return '<li><strong>' + escapeHtml(String(before)) + ' → ' + escapeHtml(String(after)) + '</strong> · ' + escapeHtml(reason) +
                    (movement.orderId ? ' · Commande #' + escapeHtml(String(movement.orderId)) : '') +
                    (movement.note ? ' · Motif : ' + escapeHtml(movement.note) : '') +
                    (date ? ' · ' + escapeHtml(date) : '') + '</li>';
            }).join("") + '</ol>' : '<p>Aucun mouvement enregistré.</p>';
        }).catch(function (error) {
            target.textContent = error.message || "Historique indisponible.";
        });
    }

    function discountLabel(discount) {
        if (discount.type === "gift") return discount.rules.gift || "Cadeau";
        return discount.type === "fixed" ? formatPrice({ price: discount.value }) : discount.value + "%";
    }

    function promotionStatus(discount) {
        if (!discount.active) return "Inactif";
        var rules = discount.rules || {};
        var dates = (rules.countries && rules.countries.length ? rules.countries : [""]).map(function (code) {
            var info = (catalogPromotionCountries || {})[code];
            return new Intl.DateTimeFormat("en-CA", {timeZone: info ? info.timezone : "Africa/Lagos", year: "numeric", month: "2-digit", day: "2-digit"}).format(new Date());
        });
        if (rules.endsOn && dates.every(function (date) { return date > rules.endsOn; })) return "Terminée — désactivée";
        if (rules.startsOn && dates.every(function (date) { return date < rules.startsOn; })) return "À venir";
        return "Actif";
    }

    function renderDeliveryRates() {
        var select = qs("#delivery-rate-id");
        var previous = select.value;
        select.innerHTML = deliveryRates.map(function (rate) { return '<option value="' + escapeHtml(rate.id) + '">' + escapeHtml(rate.commune) + '</option>'; }).join('');
        if (deliveryRates.some(function (rate) { return rate.id === previous; })) select.value = previous;
        qs("#admin-delivery-rates").innerHTML = deliveryRates.length ? deliveryRates.map(function (rate) {
            var referenceNames = {kinshasa:'Commune de Kinshasa', nsele:'Nsele', ndjili:'Ndjili', 'mont-ngafula':'Mont Ngafula'};
            var destination = (referenceNames[rate.id] || rate.commune) + ', Democratic Republic of the Congo';
            var url = 'https://www.google.com/maps/dir/?api=1&origin=' + encodeURIComponent('Avenue de la Gombe, Kinshasa') + '&destination=' + encodeURIComponent(destination) + '&travelmode=driving';
            return '<article class="bzz-admin-product"><div class="bzz-admin-product-main"><h3>' + escapeHtml(rate.commune) + '</h3><p>' + escapeHtml(rate.amount === null ? 'Tarif à confirmer' : rate.amount + ' USD par commande') + '</p><p>' + escapeHtml((rate.active ? 'Disponible' : 'Indisponible') + (typeof rate.distanceKm === 'number' ? ' · Environ ' + rate.distanceKm + ' km' : '')) + '</p><a href="' + escapeHtml(url) + '" target="_blank" rel="noopener noreferrer">Voir l’itinéraire Google Maps</a></div><div class="bzz-admin-product-actions"><button type="button" data-edit-delivery="' + escapeHtml(rate.id) + '">Modifier</button></div></article>';
        }).join('') : '<p>Aucun tarif de livraison disponible.</p>';
        fillDeliveryRate();
    }

    function fillDeliveryRate() {
        var rate = deliveryRates.find(function (item) { return item.id === qs("#delivery-rate-id").value; });
        qs("#delivery-rate-amount").value = rate && rate.amount !== null ? String(rate.amount) : "5";
        qs("#delivery-rate-active").checked = !rate || rate.active !== false;
    }

    function renderDiscounts() {
        var target = qs("#admin-discounts");

        if (!target) {
            return;
        }

        target.innerHTML = discounts.length ? discounts.map(function (discount) {
            return '' +
                '<article class="bzz-admin-product bzz-admin-code' + (discount.active ? "" : " is-hidden") + '">' +
                    '<div class="bzz-admin-product-media"><span>%</span></div>' +
                    '<div class="bzz-admin-product-main">' +
                        '<h3>' + escapeHtml(discount.code) + '</h3>' +
                        '<p>' + escapeHtml(discount.note || "Code promotionnel") + '</p>' +
                        '<div class="bzz-admin-product-meta">' +
                            '<span>' + escapeHtml(discount.type === "gift" ? "Cadeau offert" : (discount.type === "fixed" ? "Montant fixe" : "Pourcentage")) + '</span>' +
                            '<span>' + escapeHtml(discountLabel(discount)) + '</span>' +
                            ('<span>' + escapeHtml(promotionStatus(discount)) + '</span><span>' + escapeHtml((discount.rules.automatic ? 'Automatique' : 'Code manuel') + ' · ' + (discount.rules.minBv || 0) + ' BV · ' + (discount.rules.countries || []).join(', ') + ' · ' + (discount.rules.startsOn || 'Sans début') + ' au ' + (discount.rules.endsOn || 'Sans fin')) + '</span>') +
                        '</div>' +
                    '</div>' +
                    '<div class="bzz-admin-product-actions">' +
                        '<button type="button" data-edit-code="' + escapeHtml(discount.code) + '">Modifier</button>' +
                        '<button type="button" data-toggle-code="' + escapeHtml(discount.code) + '">' + (discount.active ? "Desactiver" : "Activer") + '</button>' +
                        '<button type="button" data-delete-code="' + escapeHtml(discount.code) + '">Supprimer</button>' +
                    '</div>' +
                '</article>';
        }).join("") : '<div class="bzz-admin-empty">Aucun code créé.</div>';
    }

    function renderFormationRequests() {
        var target = qs("#admin-formation-requests");
        if (!target) {
            return;
        }

        target.innerHTML = formationRequests.length ? formationRequests.map(function (request) {
            return '' +
                '<article class="bzz-admin-product bzz-admin-request">' +
                    '<div class="bzz-admin-product-media"><span>F</span></div>' +
                    '<div class="bzz-admin-product-main">' +
                        '<h3>' + escapeHtml(request.fullName) + '</h3>' +
                        '<p>' + escapeHtml(request.trainingType) + '</p>' +
                        '<div class="bzz-admin-product-meta">' +
                            '<span>' + escapeHtml(request.phone) + '</span>' +
                            '<span>' + escapeHtml(request.email || "Pas d'email") + '</span>' +
                            '<span>' + escapeHtml(request.createdAt) + '</span>' +
                        '</div>' +
                        '<p>' + escapeHtml(request.message || "Aucun message") + '</p>' +
                    '</div>' +
                    '<div class="bzz-admin-product-actions">' +
                        '<button type="button" data-delete-formation="' + escapeHtml(String(request.id)) + '">Supprimer</button>' +
                    '</div>' +
                '</article>';
        }).join("") : '<div class="bzz-admin-empty">Aucune inscription formation.</div>';
    }

    function renderConsultations() {
        var target = qs("#admin-consultations");
        if (!target) {
            return;
        }

        target.innerHTML = consultations.length ? consultations.map(function (request) {
            return '' +
                '<article class="bzz-admin-product bzz-admin-request">' +
                    '<div class="bzz-admin-product-media"><span>C</span></div>' +
                    '<div class="bzz-admin-product-main">' +
                        '<h3>' + escapeHtml(request.fullName) + '</h3>' +
                        '<p>' + escapeHtml(request.subject) + '</p>' +
                        '<div class="bzz-admin-product-meta">' +
                            '<span>' + escapeHtml(request.phone) + '</span>' +
                            '<span>' + escapeHtml(request.email || "Pas d'email") + '</span>' +
                            '<span>' + escapeHtml(request.preferredFormat || "Format non précisé") + '</span>' +
                            '<span>' + escapeHtml(request.preferredDate || "Date non précisée") + '</span>' +
                        '</div>' +
                        '<p>' + escapeHtml(request.message || "Aucun message") + '</p>' +
                    '</div>' +
                    '<div class="bzz-admin-product-actions">' +
                        '<button type="button" data-delete-consultation="' + escapeHtml(String(request.id)) + '">Supprimer</button>' +
                    '</div>' +
                '</article>';
        }).join("") : '<div class="bzz-admin-empty">Aucune demande de consultation.</div>';
    }

    function renderOrderPayment(order) {
        var receipt = order.paymentReceipt;
        if (receipt) {
            var emailLabels = {
                missing_email: "Reçu enregistré. Aucun email envoyé : adresse client absente ou invalide.",
                paused: "Reçu enregistré. Envoi en attente de la réactivation des notifications email.",
                pending: "Reçu enregistré. Email en attente d’envoi ou de nouvelle tentative.",
                sent: "Reçu envoyé par email.",
                failed: "Paiement enregistré. Échec de l’envoi du reçu : contactez le responsable du site.",
                unknown: "Reçu enregistré. État de l’envoi par email indisponible."
            };
            return '<section class="bzz-admin-payment" role="status"><h4>Paiement validé</h4><p><strong>' +
                escapeHtml(receipt.number) + '</strong> · ' + escapeHtml(receipt.amount + ' ' + receipt.currency) +
                '</p><p>' + escapeHtml(emailLabels[receipt.emailStatus] || emailLabels.unknown) + '</p></section>';
        }
        var reason = order.status === "annulee" ? "Commande annulée : validation du paiement indisponible." :
            (order.containsQuote ? "Commande sur devis : le montant définitif doit être établi avant validation." :
                (!(Number(order.total) > 0) ? "Aucun montant positif à encaisser pour cette commande." : ""));
        if (reason) {
            return '<section class="bzz-admin-payment"><h4>Paiement non validable</h4><p>' + escapeHtml(reason) + '</p></section>';
        }
        var emailNotice = !(order.customer || {}).email ?
            "Sans email client : le paiement et le reçu seront enregistrés, sans envoi par email." :
            (order.paymentEmailEnabled === false ? "Notifications email désactivées : le paiement sera enregistré et le reçu attendra leur réactivation." :
                "Le paiement sera enregistré et le reçu sera mis en attente d’envoi par email.");
        return '<form class="bzz-admin-payment bzz-admin-order-form" data-payment-confirm="' + escapeHtml(String(order.id)) + '">' +
            '<input type="hidden" name="status" value="' + escapeHtml(order.status) + '">' +
            '<fieldset><legend>Paiement à valider</legend><p>' + escapeHtml(emailNotice) + '</p>' +
            '<label>Montant reçu (USD)<input name="paymentAmount" type="number" min="0.01" step="0.01" required value="' + escapeHtml(String(order.total)) + '"></label>' +
            '<label>Moyen de paiement<select name="paymentMethod" required><option>Mobile Money</option><option>Virement bancaire</option><option>Espèces</option><option>Autre</option></select></label>' +
            '<label>Référence du paiement ou du justificatif<input name="paymentReference" type="text" required maxlength="160" placeholder="Transaction, reçu de caisse ou justificatif"></label>' +
            '<button type="submit">Valider le paiement</button></fieldset></form>';
    }

    function renderOrders() {
        var target = qs("#admin-orders");
        if (!target) return;
        target.innerHTML = orders.length ? orders.map(function (order) {
            var customer = order.customer || {};
            var customerName = [customer.firstName, customer.lastName].filter(Boolean).join(" ") || "Client";
            var items = (order.items || []).map(function (item) {
                return item.name + " × " + item.quantity;
            }).join(", ");
            var allowedStatuses = Array.isArray(order.allowedStatuses) ? order.allowedStatuses : Object.keys(orderStatuses);
            var options = allowedStatuses.map(function (status) {
                return '<option value="' + escapeHtml(status) + '"' + (status === order.status ? " selected" : "") + '>' + escapeHtml(orderStatuses[status]) + '</option>';
            }).join("");
            var history = Array.isArray(order.history) ? order.history : [];
            return '<article class="bzz-admin-product bzz-admin-request">' +
                '<div class="bzz-admin-product-media"><span><i class="fa fa-shopping-bag"></i></span></div>' +
                '<div class="bzz-admin-product-main">' +
                    '<h3>' + escapeHtml(order.number || ("#" + order.id)) + '</h3>' +
                    '<p>' + escapeHtml(customerName) + ' · ' + escapeHtml(customer.phone || "Sans téléphone") + '</p>' +
                    (order.delivery && order.delivery.included ? '<p><strong>Livraison : ' + escapeHtml(order.delivery.commune) + ' · ' + escapeHtml(order.delivery.fee) + ' USD inclus</strong></p>' : '') +
                    ((order.promotions && order.promotions.gifts) || []).map(function (gift) { return '<p><strong>Cadeau à préparer : ' + escapeHtml(gift.label) + '</strong> · ' + escapeHtml(gift.code) + '</p>'; }).join('') +
                    '<div class="bzz-admin-product-meta"><span>' + escapeHtml(order.createdAt || "") + '</span><span>' + escapeHtml(order.total + " USD") + '</span><span>' + escapeHtml(customer.city || customer.country || "Adresse à confirmer") + '</span></div>' +
                    '<p>' + escapeHtml(items || "Aucun article") + '</p>' +
                    (order.notes ? '<p><strong>Note :</strong> ' + escapeHtml(order.notes) + '</p>' : "") +
                    (order.carrier || order.trackingNumber ? '<p><strong>Livraison :</strong> ' + escapeHtml([order.carrier, order.trackingNumber].filter(Boolean).join(' · ')) + '</p>' : '') +
                    (history.length ? '<details class="bzz-admin-order-history"><summary>Historique du suivi</summary><ol>' + history.map(function (entry) {
                        return '<li><strong>' + escapeHtml(orderStatuses[entry.toStatus] || entry.toStatus || entry.status || '') + '</strong> · ' + escapeHtml(entry.createdAt || entry.created_at || entry.date || '') +
                            (entry.note ? '<p>' + escapeHtml(entry.note) + '</p>' : '') + '</li>';
                    }).join('') + '</ol></details>' : '') +
                '</div>' +
                '<div class="bzz-admin-product-actions bzz-admin-order-actions"><form class="bzz-admin-order-form" data-order-update="' + escapeHtml(String(order.id)) + '">' +
                    '<label>Statut<select name="status" class="bzz-admin-status-select" required>' + options + '</select></label>' +
                    '<label>Transporteur<input name="carrier" type="text" maxlength="120" value="' + escapeHtml(order.carrier || '') + '" placeholder="Nom du transporteur"></label>' +
                    '<label>Numéro de suivi<input name="trackingNumber" type="text" maxlength="120" value="' + escapeHtml(order.trackingNumber || '') + '" placeholder="Référence de suivi"></label>' +
                    '<label>Note visible par le client<textarea name="note" rows="2" maxlength="500" placeholder="Information de suivi à communiquer au client"></textarea></label>' +
                    '<button type="submit">Enregistrer le suivi</button>' +
                '</form>' + renderOrderPayment(order) + '</div>' +
            '</article>';
        }).join("") : '<div class="bzz-admin-empty">Aucune commande enregistrée.</div>';
    }

    function renderTestimonials() {
        var target = qs("#admin-testimonials");
        if (!target) return;
        target.innerHTML = testimonials.length ? testimonials.map(function (testimonial) {
            return '<article class="bzz-admin-product bzz-admin-request' + (testimonial.approved ? "" : " is-hidden") + '">' +
                '<div class="bzz-admin-product-media"><span>' + escapeHtml(testimonial.avatar || "AV") + '</span></div>' +
                '<div class="bzz-admin-product-main"><h3>' + escapeHtml(testimonial.name) + '</h3>' +
                    '<p>' + escapeHtml(testimonial.message) + '</p>' +
                    '<div class="bzz-admin-product-meta"><span>' + escapeHtml(testimonial.city || "Ville non précisée") + '</span><span>' + escapeHtml(testimonial.rating + "/5") + '</span><span>' + (testimonial.approved ? "Publié" : "En attente") + '</span><span>' + (testimonial.hasPublicationConsent === true ? "Accord de publication enregistré" : "Sans accord de publication") + '</span></div>' +
                '</div>' +
                '<div class="bzz-admin-product-actions">' +
                    '<button type="button" data-toggle-testimonial="' + escapeHtml(String(testimonial.id)) + '" data-approved="' + (testimonial.approved ? "0" : "1") + '"' + (!testimonial.approved && testimonial.hasPublicationConsent !== true ? ' disabled title="Accord de publication requis"' : '') + '>' + (testimonial.approved ? "Retirer" : "Publier") + '</button>' +
                    '<button type="button" data-delete-testimonial="' + escapeHtml(String(testimonial.id)) + '">Supprimer</button>' +
                '</div></article>';
        }).join("") : '<div class="bzz-admin-empty">Aucun témoignage à modérer.</div>';
    }

    function refreshAdminRequests() {
        if (!api || !api.admin) {
            return Promise.reject(new Error("Le service est temporairement indisponible. Réessayez dans quelques instants."));
        }

        return Promise.all([
            api.admin.fetchFormationRequests(),
            api.admin.fetchConsultations(),
            api.admin.fetchOrders(),
            api.admin.fetchTestimonials()
        ]).then(function (results) {
            formationRequests = Array.isArray(results[0].inscriptions) ? results[0].inscriptions : [];
            consultations = Array.isArray(results[1].consultations) ? results[1].consultations : [];
            orders = Array.isArray(results[2].orders) ? results[2].orders : [];
            orderStatuses = results[2].statuses || {};
            testimonials = Array.isArray(results[3].testimonials) ? results[3].testimonials : [];
            requestsLoaded = true;
            renderStats();
            renderFormationRequests();
            renderConsultations();
            renderOrders();
            renderTestimonials();
        }).catch(function (error) {
            qs("#admin-login-error").textContent = error.message || "Impossible de charger les demandes.";
            throw error;
        });
    }

    function resetForm() {
        var form = qs("#product-form");
        form.reset();
        qs("#product-original-id").value = "";
        qs("#product-id").readOnly = false;
        qs("#product-form-title").textContent = "Nouveau produit";
        qs("#product-category").value = categories[0] ? categories[0].id : "nutrition";
        qs("#product-stock").value = "En stock";
        qs("#product-low-stock-threshold").value = 5;
        qs("#product-active").checked = true;
    }

    function resetDiscountForm() {
        var form = qs("#discount-form");
        if (!form) {
            return;
        }

        form.reset();
        qs("#discount-original-code").value = "";
        qs("#discount-code").readOnly = false;
        qs("#discount-form-title").textContent = "Nouveau code";
        qs("#discount-type").value = "percent";
        qs("#discount-value").disabled = false;
        qs("#discount-value").required = true;
        qs("#discount-active").checked = true;
        qs("#discount-automatic").checked = true;
        qs("#discount-min-bv").value = 0;
        ["countries", "start", "end", "gift"].forEach(function (key) { qs("#discount-" + key).value = ""; });
    }

    function fillForm(product) {
        qs("#product-original-id").value = product.id;
        qs("#product-id").value = product.id;
        qs("#product-id").readOnly = true;
        qs("#product-name").value = product.name;
        qs("#product-category").value = product.category;
        qs("#product-price").value = product.price === null ? "" : product.price;
        qs("#product-price-label").value = product.priceLabel || "";
        qs("#product-bv").value = product.bv === null ? "" : product.bv;
        qs("#product-quantity").value = product.quantity === null ? "" : product.quantity;
        qs("#product-low-stock-threshold").value = product.lowStockThreshold;
        qs("#product-stock").value = product.stock || "A confirmer";
        qs("#product-image").value = product.image || "";
        qs("#product-badge").value = product.badge || "";
        qs("#product-source").value = product.sourceUrl || "";
        qs("#product-short").value = product.short || "";
        qs("#product-description").value = product.description || "";
        qs("#product-highlights").value = (product.highlights || []).join("\n");
        qs("#product-active").checked = product.active !== false;
        qs("#product-form-title").textContent = "Modifier " + product.name;
        openProductEditor();
    }

    function fillDiscountForm(discount) {
        if (!discount) {
            return;
        }

        qs("#discount-original-code").value = discount.code;
        qs("#discount-code").value = discount.code;
        qs("#discount-code").readOnly = true;
        qs("#discount-type").value = discount.type;
        qs("#discount-value").disabled = discount.type === "gift";
        qs("#discount-value").required = discount.type !== "gift";
        qs("#discount-value").value = discount.value;
        qs("#discount-note").value = discount.note || "";
        qs("#discount-active").checked = discount.active !== false;
        var rules = discount.rules || {};
        qs("#discount-automatic").checked = !!rules.automatic;
        qs("#discount-min-bv").value = rules.minBv || 0;
        qs("#discount-countries").value = (rules.countries || []).join(",");
        qs("#discount-start").value = rules.startsOn || "";
        qs("#discount-end").value = rules.endsOn || "";
        qs("#discount-gift").value = rules.gift || "";
        qs("#discount-form-title").textContent = "Modifier " + discount.code;
        qs("#discount-form").scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function formProduct(existingProduct) {
        var name = qs("#product-name").value.trim();
        var id = slugify(qs("#product-id").value || name);
        var price = toOptionalNumber(qs("#product-price").value);
        var prices = Object.assign({}, existingProduct && existingProduct.prices ? existingProduct.prices : {});

        if (price === null) {
            delete prices.rdc;
        } else {
            prices.rdc = price;
        }

        return normalizeProduct({
            id: id,
            name: name,
            category: qs("#product-category").value,
            price: price,
            prices: prices,
            priceLabel: qs("#product-price-label").value.trim(),
            bv: qs("#product-bv").value,
            quantity: qs("#product-quantity").value,
            lowStockThreshold: qs("#product-low-stock-threshold").value,
            stock: qs("#product-stock").value,
            image: qs("#product-image").value.trim(),
            badge: qs("#product-badge").value.trim(),
            sourceUrl: qs("#product-source").value.trim(),
            short: qs("#product-short").value.trim(),
            description: qs("#product-description").value.trim(),
            highlights: qs("#product-highlights").value.split(/\r?\n/).map(function (item) {
                return item.trim();
            }).filter(Boolean),
            active: qs("#product-active").checked
        });
    }

    function formDiscount() {
        return normalizeDiscount({
            code: qs("#discount-code").value,
            type: qs("#discount-type").value,
            value: qs("#discount-type").value === "gift" ? 1 : qs("#discount-value").value,
            note: qs("#discount-note").value.trim(),
            active: qs("#discount-active").checked,
            rules: {automatic: qs("#discount-automatic").checked,
                minBv: Number(qs("#discount-min-bv").value),
                countries: qs("#discount-countries").value.toUpperCase().split(/[,;\s]+/).filter(Boolean),
                startsOn: qs("#discount-start").value, endsOn: qs("#discount-end").value,
                gift: qs("#discount-gift").value.trim()}
        });
    }

    function saveFormProduct(event) {
        var originalId = qs("#product-original-id").value;
        var existingProduct = originalId ? products.find(function (item) {
            return item.id === originalId;
        }) : null;
        var product = formProduct(existingProduct);
        var duplicate = products.some(function (item) {
            return item.id === product.id && item.id !== originalId;
        });

        event.preventDefault();

        if (!product.name) {
            return;
        }

        if (duplicate) {
            alert("Cet identifiant produit existe deja.");
            return;
        }

        api.admin.saveProduct(product, originalId).then(function () {
            return refreshAdminCatalog();
        }).then(resetForm).catch(function (error) {
            alert(error.message || "Impossible d'enregistrer ce produit.");
        });
    }

    function saveFormDiscount(event) {
        var originalCode = qs("#discount-original-code").value;
        var discount = formDiscount();
        var duplicate = discounts.some(function (item) {
            return item.code === discount.code && item.code !== originalCode;
        });

        event.preventDefault();

        if (!discount.code || discount.value <= 0) {
            alert("Entre un code et une valeur superieure a 0.");
            return;
        }

        if (discount.type === "percent" && discount.value > 100) {
            alert("Un code en pourcentage ne peut pas depasser 100%.");
            return;
        }

        if (duplicate) {
            alert("Ce code existe deja.");
            return;
        }

        api.admin.saveDiscount(discount, originalCode).then(function () {
            return refreshAdminCatalog();
        }).then(resetDiscountForm).catch(function (error) {
            alert(error.message || "Impossible d'enregistrer ce code.");
        });
    }

    function exportProducts() {
        var payload = {
            products: products.map(normalizeProduct),
            discounts: discounts.map(normalizeDiscount),
            exportedAt: new Date().toISOString()
        };
        var blob = new Blob([JSON.stringify(payload, null, 2)], { type: "application/json" });
        var url = URL.createObjectURL(blob);
        var link = document.createElement("a");
        link.href = url;
        link.download = "edigit-catalogue.json";
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    }

    function importProducts(file) {
        var reader = new FileReader();
        reader.onload = function () {
            try {
                var imported = JSON.parse(reader.result);
                var importedProducts = Array.isArray(imported) ? imported : imported.products;
                var importedDiscounts = Array.isArray(imported) ? discounts : imported.discounts;

                if (!Array.isArray(importedProducts)) {
                    throw new Error("Format invalide");
                }

                if (importedDiscounts && !Array.isArray(importedDiscounts)) {
                    throw new Error("Format invalide");
                }

                api.admin.importCatalog({
                    products: importedProducts,
                    discounts: importedDiscounts || []
                }).then(function (payload) {
                    applyAdminCatalog(payload);
                    resetForm();
                    resetDiscountForm();
                }).catch(function (error) {
                    alert(error.message || "Impossible d'importer ce fichier JSON.");
                });
            } catch (error) {
                alert("Impossible d'importer ce fichier JSON.");
            }
        };
        reader.readAsText(file);
    }

    function setAdminEntryMode(setupRequired) {
        var loginForm = qs("#admin-login-form");
        var legacyLogin = qs("#admin-legacy-login");
        var setupPanel = qs("#admin-setup-panel");
        var intro = qs("#admin-login-intro");

        if (loginForm) {
            loginForm.hidden = !!setupRequired;
        }
        if (legacyLogin) {
            legacyLogin.hidden = !!setupRequired;
        }
        if (setupPanel) {
            setupPanel.hidden = !setupRequired;
        }
        if (intro) {
            intro.textContent = setupRequired
                ? "Crée ton premier accès sécurisé avec le code privé d’activation."
                : "Connecte-toi avec ton email administrateur pour gérer le catalogue, le stock, les formations et les rendez-vous.";
        }
    }

    function updateAdminEntryMode() {
        if (!api || !api.admin || !api.admin.status) {
            var error = qs("#admin-login-error");
            if (error) {
                error.textContent = "Le service est temporairement indisponible. Réessayez dans quelques instants.";
            }
            return Promise.resolve();
        }

        return api.admin.status().then(function (status) {
            setAdminEntryMode(status && status.setupRequired);
        }).catch(function (error) {
            var loginError = qs("#admin-login-error");
            if (loginError) {
                loginError.textContent = error.message || "Impossible de vérifier l’accès administrateur.";
            }
        });
    }

    function wireEvents() {
        qs("#admin-login-form").addEventListener("submit", function (event) {
            var email = qs("#admin-email").value;
            var password = qs("#admin-password").value;
            event.preventDefault();
            qs("#admin-login-error").textContent = "";
            if (!api || !api.admin) {
                qs("#admin-login-error").textContent = "Le service est temporairement indisponible. Réessayez dans quelques instants.";
                return;
            }
            api.admin.login({
                email: email,
                password: password
            }).then(function () {
                unlock();
            }).catch(function (error) {
                qs("#admin-login-error").textContent = error.message || "Identifiants administrateur incorrects.";
            });
        });

        qs("#admin-legacy-login-form").addEventListener("submit", function (event) {
            var passcode = qs("#admin-passcode").value;
            event.preventDefault();
            qs("#admin-login-error").textContent = "";
            if (!api || !api.admin) {
                qs("#admin-login-error").textContent = "Le service est temporairement indisponible. Réessayez dans quelques instants.";
                return;
            }
            api.admin.login(passcode).then(function () {
                unlock();
            }).catch(function (error) {
                qs("#admin-login-error").textContent = error.message || "Code admin incorrect.";
            });
        });

        qs("#admin-setup-form").addEventListener("submit", function (event) {
            event.preventDefault();
            qs("#admin-setup-error").textContent = "";
            if (!api || !api.admin || !api.admin.register) {
                qs("#admin-setup-error").textContent = "API administrateur indisponible.";
                return;
            }
            api.admin.register({
                fullName: qs("#admin-setup-name").value,
                email: qs("#admin-setup-email").value,
                password: qs("#admin-setup-password").value,
                setupCode: qs("#admin-setup-code").value
            }).then(function () {
                unlock();
            }).catch(function (error) {
                qs("#admin-setup-error").textContent = error.message || "Impossible de créer l’administrateur.";
            });
        });

        qs("#admin-lock").addEventListener("click", lock);
        qs("#product-reset").addEventListener("click", resetForm);
        qs("#product-form").addEventListener("submit", saveFormProduct);
        qs("#delivery-rate-id").addEventListener("change", fillDeliveryRate);
        qs("#admin-delivery-rates").addEventListener("click", function (event) {
            var button = event.target.closest('[data-edit-delivery]');
            if (!button) return;
            qs("#delivery-rate-id").value = button.getAttribute('data-edit-delivery'); fillDeliveryRate();
            qs("#delivery-rate-form").scrollIntoView({block: "start", behavior: "instant"});
        });
        qs("#delivery-rate-form").addEventListener("submit", function (event) {
            event.preventDefault();
            var button = this.querySelector('[type="submit"]'); button.disabled = true;
            var rate = {id: qs("#delivery-rate-id").value, amount: Number(qs("#delivery-rate-amount").value), active: qs("#delivery-rate-active").checked};
            api.admin.saveDeliveryRate(rate).then(refreshAdminCatalog).then(function () { qs("#delivery-rate-feedback").textContent = "Tarif de livraison enregistré."; }).catch(function (error) { qs("#delivery-rate-feedback").textContent = error.message || "Le tarif n’a pas été enregistré."; }).finally(function () { button.disabled = false; });
        });
        qs("#discount-reset").addEventListener("click", resetDiscountForm);
        qs("#discount-form").addEventListener("submit", saveFormDiscount);
        qs("#discount-type").addEventListener("change", function () {
            var gift = this.value === "gift";
            qs("#discount-value").required = !gift;
            qs("#discount-value").disabled = gift;
            if (gift) qs("#discount-value").value = 1;
        });
        qs("#admin-search").addEventListener("input", function () {
            search = this.value;
            renderProducts();
        });
        qs("#admin-export").addEventListener("click", exportProducts);
        qs("#admin-import").addEventListener("change", function () {
            if (this.files && this.files[0]) {
                importProducts(this.files[0]);
                this.value = "";
            }
        });
        qs("#admin-restore").addEventListener("click", function () {
            if (confirm("Restaurer le catalogue initial ? Les modifications en base seront remplacees.")) {
                api.admin.resetProducts().then(function (payload) {
                    applyAdminCatalog(payload);
                    resetForm();
                }).catch(function (error) {
                    alert(error.message || "Impossible de restaurer le catalogue.");
                });
            }
        });
        qs("#product-name").addEventListener("input", function () {
            if (!qs("#product-original-id").value) {
                qs("#product-id").value = slugify(this.value);
            }
        });
        qs("#admin-products").addEventListener("click", function (event) {
            var editId = event.target.getAttribute("data-edit");
            var deleteId = event.target.getAttribute("data-delete");
            var duplicateId = event.target.getAttribute("data-duplicate");
            var toggleId = event.target.getAttribute("data-toggle");
            var movementButton = event.target.closest("[data-load-stock-movements]");

            if (movementButton) {
                loadStockMovements(movementButton.getAttribute("data-load-stock-movements"), movementButton.closest(".bzz-admin-stock-panel"));
            }

            if (editId) {
                fillForm(products.find(function (item) { return item.id === editId; }));
            }

            if (duplicateId) {
                var original = products.find(function (item) { return item.id === duplicateId; });
                if (original) {
                    var copy = normalizeProduct(Object.assign({}, original, {
                        id: original.id + "-copie",
                        name: original.name + " copie"
                    }));
                    api.admin.saveProduct(copy).then(refreshAdminCatalog).catch(function (error) {
                        alert(error.message || "Impossible de dupliquer ce produit.");
                    });
                }
            }

            if (toggleId) {
                var toggleProduct = products.find(function (item) { return item.id === toggleId; });
                if (toggleProduct) {
                    toggleProduct.active = toggleProduct.active === false;
                    api.admin.saveProduct(toggleProduct, toggleId).then(refreshAdminCatalog).catch(function (error) {
                        alert(error.message || "Impossible de modifier la visibilite.");
                    });
                }
            }

            if (deleteId && confirm("Supprimer ce produit de la base ?")) {
                api.admin.deleteProduct(deleteId).then(function () {
                    return refreshAdminCatalog();
                }).then(resetForm).catch(function (error) {
                    alert(error.message || "Impossible de supprimer ce produit.");
                });
            }
        });

        qs("#admin-products").addEventListener("submit", function (event) {
            var form = event.target.closest("[data-stock-adjust]");
            if (!form) return;
            event.preventDefault();
            var values = new FormData(form);
            var quantity = Number(values.get("quantity"));
            var reason = String(values.get("reason") || "").trim();
            if (!Number.isInteger(quantity) || quantity < 0 || reason.length < 3 || reason.length > 200) {
                alert("Saisissez une quantité entière positive ou nulle et un motif de 3 à 200 caractères.");
                return;
            }
            var button = form.querySelector('[type="submit"]');
            if (button.disabled) return;
            button.disabled = true;
            button.textContent = "Enregistrement...";
            var productId = form.getAttribute("data-stock-adjust");
            api.admin.adjustStock(productId, quantity, reason).then(refreshAdminCatalog).then(function () {
                var updatedForm = Array.from(qs("#admin-products").querySelectorAll("[data-stock-adjust]")).find(function (candidate) {
                    return candidate.getAttribute("data-stock-adjust") === productId;
                });
                if (updatedForm) {
                    var panel = updatedForm.closest(".bzz-admin-stock-panel");
                    panel.open = true;
                    loadStockMovements(productId, panel);
                }
            }).catch(function (error) {
                button.disabled = false;
                button.textContent = "Enregistrer";
                alert(error.message || "Impossible de modifier le stock.");
            });
        });

        qs("#admin-discounts").addEventListener("click", function (event) {
            var editCode = event.target.getAttribute("data-edit-code");
            var deleteCode = event.target.getAttribute("data-delete-code");
            var toggleCode = event.target.getAttribute("data-toggle-code");

            if (editCode) {
                fillDiscountForm(discounts.find(function (item) { return item.code === editCode; }));
            }

            if (toggleCode) {
                var toggleDiscount = discounts.find(function (item) { return item.code === toggleCode; });
                if (toggleDiscount) {
                    toggleDiscount.active = toggleDiscount.active === false;
                    api.admin.saveDiscount(toggleDiscount, toggleCode).then(refreshAdminCatalog).catch(function (error) {
                        alert(error.message || "Impossible de modifier ce code.");
                    });
                }
            }

            if (deleteCode && confirm("Supprimer ce code ?")) {
                api.admin.deleteDiscount(deleteCode).then(function () {
                    return refreshAdminCatalog();
                }).then(resetDiscountForm).catch(function (error) {
                    alert(error.message || "Impossible de supprimer ce code.");
                });
            }
        });

        qs("#admin-formation-requests").addEventListener("click", function (event) {
            var deleteId = event.target.getAttribute("data-delete-formation");
            if (deleteId && confirm("Supprimer cette inscription ?")) {
                api.admin.deleteFormationRequest(deleteId).then(function () {
                    return refreshAdminRequests();
                }).catch(function (error) {
                    alert(error.message || "Impossible de supprimer cette inscription.");
                });
            }
        });

        qs("#admin-consultations").addEventListener("click", function (event) {
            var deleteId = event.target.getAttribute("data-delete-consultation");
            if (deleteId && confirm("Supprimer cette demande ?")) {
                api.admin.deleteConsultation(deleteId).then(function () {
                    return refreshAdminRequests();
                }).catch(function (error) {
                    alert(error.message || "Impossible de supprimer cette demande.");
                });
            }
        });

        qs("#admin-orders").addEventListener("submit", function (event) {
            var form = event.target.closest("[data-order-update], [data-payment-confirm]");
            if (!form) return;
            event.preventDefault();
            var values = new FormData(form);
            var confirmPayment = form.hasAttribute("data-payment-confirm");
            var button = form.querySelector('[type="submit"]');
            if (button.disabled) return;
            if (confirmPayment && !window.confirm("Confirmez-vous avoir vérifié et reçu le paiement intégral de " + values.get("paymentAmount") + " USD ? Cette action enregistre le paiement.")) return;
            var buttonLabel = button.textContent;
            button.disabled = true;
            button.textContent = "Enregistrement...";
            var payload = { status: String(values.get("status") || "") };
            if (confirmPayment) {
                Object.assign(payload, {
                    confirmPayment: true,
                    paymentAmount: Number(values.get("paymentAmount") || 0),
                    paymentMethod: String(values.get("paymentMethod") || ""),
                    paymentReference: String(values.get("paymentReference") || "").trim()
                });
            } else {
                Object.assign(payload, {
                    carrier: String(values.get("carrier") || "").trim(),
                    trackingNumber: String(values.get("trackingNumber") || "").trim(),
                    note: String(values.get("note") || "").trim()
                });
            }
            api.admin.updateOrderStatus(form.getAttribute(confirmPayment ? "data-payment-confirm" : "data-order-update"), payload).then(function (data) {
                if (data.order) {
                    orders = orders.map(function (order) { return order.id === data.order.id ? data.order : order; });
                    renderOrders();
                    renderOverview();
                } else {
                    return refreshAdminRequests();
                }
            }).catch(function (error) {
                button.disabled = false;
                button.textContent = buttonLabel;
                alert(error.message || (confirmPayment ? "Impossible de valider le paiement." : "Impossible d'enregistrer le suivi de la commande."));
            });
        });

        qs("#admin-testimonials").addEventListener("click", function (event) {
            var toggleId = event.target.getAttribute("data-toggle-testimonial");
            var deleteId = event.target.getAttribute("data-delete-testimonial");
            if (toggleId) {
                api.admin.updateTestimonial(toggleId, {
                    approved: event.target.getAttribute("data-approved") === "1"
                }).then(refreshAdminRequests).catch(function (error) {
                    alert(error.message || "Impossible de modifier le témoignage.");
                });
            }
            if (deleteId && confirm("Supprimer définitivement ce témoignage ?")) {
                api.admin.deleteTestimonial(deleteId).then(refreshAdminRequests).catch(function (error) {
                    alert(error.message || "Impossible de supprimer le témoignage.");
                });
            }
        });
    }

    function init() {
        document.addEventListener("error", function (event) {
            var image = event.target;
            if (image && image.tagName === "IMG" && image.hasAttribute("data-admin-image")) image.style.display = "none";
        }, true);
        wireDashboard();
        wireWellnessPrograms();
        wireEvents();
        if (qs("#admin-analytics-refresh")) qs("#admin-analytics-refresh").addEventListener("click", refreshAnalytics);
        if (api && api.admin) {
            api.admin.session().then(unlock).catch(updateAdminEntryMode);
        } else {
            updateAdminEntryMode();
        }
    }

    init();
})();
