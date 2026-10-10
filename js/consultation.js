(function () {
    "use strict";

    var trainingCategories = [
        { id: "products", label: "Produits Bzzworld" },
        { id: "online-sales", label: "Vente en ligne" },
        { id: "business", label: "Business & Réseau" },
        { id: "communication", label: "Communication digitale" }
    ];

    var trainingFormats = [
        { id: "hybrid", label: "En ligne ou présentiel" },
        { id: "online", label: "En ligne" },
        { id: "flexible", label: "Groupe ou individuel" },
        { id: "workshop", label: "Atelier pratique" }
    ];

    var trainings = [
        {
            id: "formation-produits-bzzworld",
            title: "Formation Produits Bzzworld",
            category: "products",
            format: "hybrid",
            image: "img/formations/formation-produits-bzzworld.webp",
            description: "Comprendre les familles de produits Bzzworld, leurs usages, les précautions importantes et la manière de bien orienter les clients.",
            priceUsd: 15,
            priceLabel: "$15"
        },
        {
            id: "formation-vente-en-ligne",
            title: "Formation Vente en ligne",
            category: "online-sales",
            format: "online",
            image: "img/formations/formation-vente-en-ligne.webp",
            description: "Apprendre à vendre sur WhatsApp Business, Facebook, Instagram et TikTok avec une méthode simple et professionnelle.",
            priceUsd: 25,
            priceLabel: "$25"
        },
        {
            id: "formation-business-reseau",
            title: "Formation Business & Réseau",
            category: "business",
            format: "flexible",
            image: "img/formations/formation-business-reseau.webp",
            description: "Structurer une activité de vente, suivre ses prospects et comprendre les coûts et règles du réseau. Aucun revenu ni résultat commercial n’est garanti.",
            priceUsd: 30,
            priceLabel: "$30"
        },
        {
            id: "formation-communication-digitale",
            title: "Formation Communication Digitale",
            category: "communication",
            format: "workshop",
            image: "img/formations/formation-communication-digitale.webp",
            description: "Créer des contenus, organiser un calendrier de publication et améliorer sa présence professionnelle sur les réseaux sociaux.",
            priceUsd: 35,
            priceLabel: "$35"
        }
    ];

    var trainingState = {
        category: "all",
        search: "",
        format: "all",
        sort: "featured"
    };

    function qs(selector) {
        return document.querySelector(selector);
    }

    function qsa(selector) {
        return Array.prototype.slice.call(document.querySelectorAll(selector));
    }

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function labelFor(items, id) {
        var item = items.find(function (entry) {
            return entry.id === id;
        });
        return item ? item.label : id;
    }

    function trainingCard(training) {
        var title = escapeHtml(training.title);
        var category = escapeHtml(labelFor(trainingCategories, training.category));
        var format = escapeHtml(labelFor(trainingFormats, training.format));

        var priceLabel = escapeHtml(training.priceLabel || "Prix sur demande");
        var priceUsd = escapeHtml(String(training.priceUsd || ""));

        return "" +
            '<div class="col-lg-4 col-md-6 mix ' + escapeHtml(training.category) + '">' +
                '<div class="product__item bzz-product-card bzz-training-card">' +
                    '<a class="product__item__pic bzz-product-media bzz-training-media" href="#formation-request" data-training-request="' + title + '" data-price-usd="' + priceUsd + '">' +
                        '<div class="bzz-card-placeholder">' +
                            '<img src="' + escapeHtml(training.image) + '" alt="' + title + '" loading="lazy">' +
                        '</div>' +
                        '<div class="label new">Formation</div>' +
                        '<span class="bzz-product-quick">S\'inscrire</span>' +
                    '</a>' +
                    '<div class="product__item__text">' +
                        '<div class="bzz-product-meta"><span>' + category + '</span><span>' + format + '</span></div>' +
                        '<h6><a href="#formation-request" data-training-request="' + title + '" data-price-usd="' + priceUsd + '">' + title + '</a></h6>' +
                        '<p class="bzz-product-short">' + escapeHtml(training.description) + '</p>' +
                        '<p class="bzz-product-stock">Inscriptions ouvertes</p>' +
                        '<div class="bzz-product-bottom">' +
                            '<div class="product__price">' + priceLabel + '</div>' +
                            '<button type="button" class="bzz-card-cart" data-training-request="' + title + '" data-price-usd="' + priceUsd + '" aria-label="S\'inscrire à ' + title + '"><span class="icon_profile"></span></button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function renderTrainingCards() {
        var grid = qs("#training-products");
        var summary = qs("#training-summary");
        var filtered = trainings.filter(function (training) {
            var matchCategory = trainingState.category === "all" || training.category === trainingState.category;
            var matchFormat = trainingState.format === "all" || training.format === trainingState.format;
            var text = (training.title + " " + training.description + " " +
                labelFor(trainingCategories, training.category) + " " +
                labelFor(trainingFormats, training.format)).toLowerCase();
            var matchSearch = !trainingState.search || text.indexOf(trainingState.search.toLowerCase()) !== -1;
            return matchCategory && matchFormat && matchSearch;
        });

        if (!grid) {
            return;
        }

        filtered.sort(function (a, b) {
            if (trainingState.sort === "name") {
                return a.title.localeCompare(b.title);
            }
            if (trainingState.sort === "format") {
                return labelFor(trainingFormats, a.format).localeCompare(labelFor(trainingFormats, b.format));
            }
            return trainings.indexOf(a) - trainings.indexOf(b);
        });

        qsa("[data-training-category]").forEach(function (button) {
            button.classList.toggle(
                "active",
                button.getAttribute("data-training-category") === trainingState.category
            );
        });

        if (summary) {
            summary.textContent = filtered.length + " formation(s) trouvée(s)";
        }

        grid.innerHTML = filtered.length
            ? filtered.map(trainingCard).join("")
            : '<div class="col-lg-12"><div class="bzz-empty">Aucune formation ne correspond à votre recherche.</div></div>';
    }

    function renderTrainingCatalogue() {
        var sidebar = qs("#training-sidebar");
        var content = qs("#training-catalogue-content");

        if (!sidebar || !content) {
            return;
        }

        sidebar.innerHTML = "" +
            '<div class="sidebar__categories bzz-shop-filter bzz-sidebar-panel">' +
                '<div class="section-title"><h4>Catégories</h4></div>' +
                '<ul>' +
                    '<li><button type="button" data-training-category="all">Toutes les formations <span>(' + trainings.length + ')</span></button></li>' +
                    trainingCategories.map(function (category) {
                        var count = trainings.filter(function (training) {
                            return training.category === category.id;
                        }).length;
                        return '<li><button type="button" data-training-category="' + escapeHtml(category.id) + '">' +
                            escapeHtml(category.label) + ' <span>(' + count + ')</span></button></li>';
                    }).join("") +
                '</ul>' +
            '</div>' +
            '<div class="sidebar__filter bzz-shop-note bzz-sidebar-panel">' +
                '<div class="section-title"><h4>Modalités</h4></div>' +
                '<p>Choisissez une catégorie ou un format, puis cliquez sur une formation pour préremplir votre demande.</p>' +
            '</div>';

        content.innerHTML = "" +
            '<div class="col-lg-12">' +
                '<div class="bzz-shop-head">' +
                    '<div>' +
                        '<span class="bzz-kicker">Catalogue E-Digit</span>' +
                        '<h2>Formations disponibles</h2>' +
                    '</div>' +
                    '<a href="#formation-modal" data-training-request="Catalogue de formation">Faire une demande</a>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-12">' +
                '<div class="bzz-store-toolbar">' +
                    '<input id="training-search" type="search" placeholder="Rechercher une formation">' +
                    '<select id="training-format" aria-label="Filtrer par format">' +
                        '<option value="all">Tous les formats</option>' +
                        trainingFormats.map(function (format) {
                            return '<option value="' + escapeHtml(format.id) + '">' + escapeHtml(format.label) + '</option>';
                        }).join("") +
                    '</select>' +
                    '<select id="training-sort" aria-label="Trier les formations">' +
                        '<option value="featured">Mise en avant</option>' +
                        '<option value="name">Nom</option>' +
                        '<option value="format">Format</option>' +
                    '</select>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-12"><div id="training-summary" class="bzz-shop-summary"></div></div>' +
            '<div id="training-products" class="bzz-shop-grid row"></div>';

        qs("#training-search").addEventListener("input", function () {
            trainingState.search = this.value;
            renderTrainingCards();
        });

        qs("#training-format").addEventListener("change", function () {
            trainingState.format = this.value;
            renderTrainingCards();
        });

        qs("#training-sort").addEventListener("change", function () {
            trainingState.sort = this.value;
            renderTrainingCards();
        });

        renderTrainingCards();
    }

    function showFeedback(element, message, success) {
        if (!element) {
            return;
        }
        element.textContent = message;
        element.className = "consultation-feedback" +
            (success ? " consultation-feedback--success" : " consultation-feedback--error");
    }

    function resetFeedback(element) {
        if (!element) {
            return;
        }
        element.textContent = "";
        element.className = "consultation-feedback";
    }

    function serializeForm(form) {
        var data = {};
        Array.prototype.slice.call(form.elements).forEach(function (field) {
            if (!field.name || field.disabled) {
                return;
            }
            if ((field.type === "checkbox" || field.type === "radio") && !field.checked) {
                return;
            }
            if (field.tagName === "SELECT") {
                data[field.name] = field.value;
                return;
            }
            if (
                field.tagName === "TEXTAREA" ||
                field.type === "text" ||
                field.type === "email" ||
                field.type === "tel" ||
                field.type === "date" ||
                field.type === "time" ||
                field.type === "hidden" ||
                field.type === "checkbox" ||
                field.type === "radio"
            ) {
                data[field.name] = field.value.trim();
            }
        });
        return data;
    }

    function validateEmail(email) {
        return !email || /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email);
    }

    function addMessageDetail(message, label, value) {
        if (!value) {
            return message || "";
        }
        return label + " : " + value + (message ? "\n\n" + message : "");
    }

    function selectValue(select, value) {
        if (!select || !value) {
            return;
        }
        select.value = value;
        select.dispatchEvent(new Event("change", { bubbles: true }));
    }

    function setRequestedItem(name, priceUsd) {
        var requestedItem = qs("#formation-item");
        var priceInput = qs("#formation-price");
        var cleanName = (name || "").trim();
        var cleanPrice = (priceUsd || "").toString().trim();

        if (requestedItem) {
            requestedItem.value = cleanPrice ? (cleanName + " - $" + cleanPrice) : cleanName;
        }
        if (priceInput) {
            priceInput.value = cleanPrice;
        }
    }

    function selectTraining(value, priceUsd) {
        selectValue(qs("#formation-type"), value);
        setRequestedItem(value || "", priceUsd || "");
    }

    function cartKey() {
        return "bzzworld_cart_v1";
    }

    function addTrainingToCart(id, quantity) {
        var amount = Math.max(parseInt(quantity, 10) || 1, 1);
        var cart = [];

        try {
            cart = JSON.parse(localStorage.getItem(cartKey()) || "[]");
            if (!Array.isArray(cart)) {
                cart = [];
            }
        } catch (error) {
            cart = [];
        }

        var existing = cart.find(function (item) {
            return item && item.id === id;
        });

        if (existing) {
            existing.quantity = Math.max(parseInt(existing.quantity, 10) || 0, 0) + amount;
        } else {
            cart.push({ id: id, quantity: amount });
        }

        try { localStorage.setItem(cartKey(), JSON.stringify(cart)); } catch (error) {}
    }

    function showToast(message) {
        var toast = document.getElementById("bzz-toast");

        if (!toast) {
            toast = document.createElement("div");
            toast.id = "bzz-toast";
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.add("active");
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(function () {
            toast.classList.remove("active");
        }, 2200);
    }

    function openModal(selector) {
        if (!selector || typeof window.jQuery === "undefined") {
            return;
        }
        window.jQuery(selector).modal("show");
    }

    function closeModal(selector) {
        if (!selector || typeof window.jQuery === "undefined") {
            return;
        }
        window.jQuery(selector).modal("hide");
    }

    function sendBooking(consultationForm) {
        var feedback = qs("#consultation-feedback");
        var payload = serializeForm(consultationForm);
        resetFeedback(feedback);

        if (!payload.fullName || !payload.phone || !payload.subject) {
            showFeedback(feedback, "Veuillez remplir le nom, le téléphone et le type de consultation.", false);
            return;
        }
        if (!validateEmail(payload.email)) {
            showFeedback(feedback, "Email invalide.", false);
            return;
        }
        if (payload.honeypot) {
            showFeedback(feedback, "Demande invalide.", false);
            return;
        }
        if (payload.legalAccepted !== "1") {
            showFeedback(feedback, "Consultez la politique de confidentialité et confirmez votre accord avant l’envoi.", false);
            return;
        }

        if (!/^\+?[0-9\s().-]+$/.test(payload.phone) || !/^\d{6,15}$/.test(payload.phone.replace(/\D/g, ""))) {
            showFeedback(feedback, "Entrez un numéro de téléphone valide (6 à 15 chiffres).", false);
            return;
        }

        if (!payload.priceUsd) {
            payload.priceUsd = "20";
        }
        if (consultationForm.dataset.submitting === "1") return;
        if (!window.EDIGIT_API || !window.EDIGIT_API.submitConsultation) {
            showFeedback(feedback, "Le service est indisponible. Rechargez la page puis réessayez.", false);
            return;
        }
        consultationForm.dataset.submitting = "1";
        var submitButton = consultationForm.querySelector('[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        showFeedback(feedback, "Enregistrement en cours...", true);
        payload.legalAccepted = true;
        window.EDIGIT_API.submitConsultation(payload).then(function () {
            consultationForm.reset();
            showFeedback(
                feedback,
                "Votre demande de rendez-vous est enregistrée. Nous vous recontacterons pour confirmer le créneau.",
                true
            );

        }).catch(function (error) {
            showFeedback(feedback, error.message || "Impossible d'envoyer la demande.", false);
        }).finally(function () {
            consultationForm.dataset.submitting = "0";
            if (submitButton) submitButton.disabled = false;
        });
    }

    function init() {
        var formationForm = qs("#formation-form");
        var consultationForm = qs("#consultation-form");

        renderTrainingCatalogue();

        document.addEventListener("click", function (event) {
            var trainingRequest = event.target.closest("[data-training-request]");
            var ebookRequest = event.target.closest("[data-ebook-request]");
            var consultationRequest = event.target.closest("[data-consultation-request]");
            var trainingCategory = event.target.closest("[data-training-category]");

            if (trainingCategory) {
                event.preventDefault();
                trainingState.category = trainingCategory.getAttribute("data-training-category") || "all";
                renderTrainingCards();
                return;
            }

            if (trainingRequest) {
                event.preventDefault();
                var trainingName = trainingRequest.getAttribute("data-training-request") || "";
                var training = trainings.find(function (entry) {
                    return entry.title === trainingName;
                });
                if (training) {
                    addTrainingToCart(training.id, 1);
                    showToast(training.title + " ajouté au panier");
                    window.setTimeout(function () {
                        window.location.href = "./shop-cart.php";
                    }, 300);
                } else {
                    addTrainingToCart("formation-produits-bzzworld", 1);
                    showToast("Formation ajoutée au panier");
                    window.setTimeout(function () {
                        window.location.href = "./shop-cart.php";
                    }, 300);
                }
            }

            if (ebookRequest) {
                event.preventDefault();
                var ebookType = (ebookRequest.getAttribute("data-ebook-request") || "").toLowerCase();
                var ebookMap = {
                    "guide pratique de la vente en ligne": "ebook-guide-vente-en-ligne",
                    "manuel d'accompagnement bzzworld": "ebook-manuel-bzzworld",
                    "carnet de suivi business": "ebook-carnet-suivi-business"
                };
                var ebookId = ebookMap[ebookType] || "ebook-guide-vente-en-ligne";
                addTrainingToCart(ebookId, 1);
                showToast("Ebook ajouté au panier");
                window.setTimeout(function () {
                    window.location.href = "./shop-cart.php";
                }, 300);
            }

            if (consultationRequest) {
                selectValue(qs("#consultation-subject"), consultationRequest.getAttribute("data-consultation-request"));
                var consultationPriceInput = qs("#consultation-price");
                if (consultationPriceInput) {
                    consultationPriceInput.value = "20";
                }
                openModal("#consultation-modal");
            }
        });

        if (formationForm) {
            formationForm.addEventListener("submit", function (event) {
                event.preventDefault();
                var feedback = qs("#formation-feedback");
                var payload = serializeForm(formationForm);
                resetFeedback(feedback);

                if (!payload.trainingType) {
                    showFeedback(feedback, "Choisissez une formation à ajouter au panier.", false);
                    return;
                }

                var training = trainings.find(function (entry) {
                    return entry.title === payload.trainingType;
                });

                if (!training && payload.requestedItem) {
                    training = trainings.find(function (entry) {
                        return payload.requestedItem.indexOf(entry.title) === 0;
                    });
                }

                if (!training) {
                    showFeedback(feedback, "Cette demande formation doit passer par la boutique panier.", false);
                    setTimeout(function () {
                        window.location.href = "./shop.php";
                    }, 700);
                    return;
                }

                addTrainingToCart(training.id, 1);
                showFeedback(feedback, "Formation ajoutée au panier. Redirection...", true);
                setTimeout(function () {
                    closeModal("#formation-modal");
                    window.location.href = "./shop-cart.php";
                }, 500);
            });
        }

        if (consultationForm) {
            consultationForm.addEventListener("submit", function (event) {
                event.preventDefault();
                sendBooking(consultationForm);
            });
        }
    }

    document.addEventListener("DOMContentLoaded", init);
})();
