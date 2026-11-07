(function () {
    "use strict";

    var api = window.EDIGIT_API;
    var msgEl = document.getElementById("account-msg");
    var guestView = document.getElementById("guest-view");
    var customerView = document.getElementById("customer-view");
    var loginForm = document.getElementById("login-form");
    var registerForm = document.getElementById("register-form");
    var profileForm = document.getElementById("profile-form");
    var logoutBtn = document.getElementById("logout-btn");
    var ordersList = document.getElementById("orders-list");
    var favoritesList = document.getElementById("favorites-list");
    var activitiesList = document.getElementById("activities-list");
    var dashboardGreeting = document.getElementById("dashboard-greeting");
    var dashboardSummary = document.getElementById("dashboard-summary");
    var regCountry = document.getElementById("reg-country");
    var regCitySelect = document.getElementById("reg-city-select");
    var regCityInput = document.getElementById("reg-city");
    var regLegal = document.getElementById("reg-legal");
    var whatsappRegisterBtn = document.getElementById("whatsapp-register-btn");
    var googleRegisterBtn = document.getElementById("google-register-btn");
    var siteContacts = window.EDIGIT_SITE_CONTACTS || [
        { name: "Aimee Silvie Nana", role: "Conseillère", phone: "+243991768556", label: "+243 991 768 556" },
        { name: "Responsable livraison", role: "Livraison", phone: "+243899115285", label: "+243 899 115 285" },
        { name: "Traitement des commandes", role: "Commandes", phone: "+243849268413", label: "+243 849 268 413" }
    ];
    var socialLinks = window.EDIGIT_SOCIAL_LINKS || {
        facebook: { label: "E-Digit Officiel", url: "https://www.facebook.com/EDigitOfficiel" },
        instagram: { label: "@e_digit_officiel", url: "https://www.instagram.com/e_digit_officiel/" }
    };
    var defaultWhatsappMessage = window.EDIGIT_WHATSAPP_DEFAULT_MESSAGE || "Bonjour E-Digit Shop, je suis intéressé par vos produits. J'aimerais avoir plus d'informations.";

    var countryCityMap = {
        "Afrique du Sud": ["Johannesburg", "Le Cap", "Durban", "Pretoria"],
        "Allemagne": ["Berlin", "Munich", "Hambourg", "Francfort"],
        "Arabie saoudite": ["Riyad", "Djeddah", "Dammam", "La Mecque"],
        "Argentine": ["Buenos Aires", "Cordoba", "Rosario", "Mendoza"],
        "Australie": ["Sydney", "Melbourne", "Brisbane", "Perth"],
        "Belgique": ["Bruxelles", "Anvers", "Gand", "Liège"],
        "Brésil": ["Sao Paulo", "Rio de Janeiro", "Brasilia", "Salvador"],
        "Canada": ["Toronto", "Montréal", "Vancouver", "Calgary"],
        "Chine": ["Pékin", "Shanghai", "Shenzhen", "Guangzhou"],
        "Côte d’Ivoire": ["Abidjan", "Yamoussoukro", "Bouaké", "San Pedro"],
        "Égypte": ["Le Caire", "Alexandrie", "Gizeh", "Louxor"],
        "Émirats arabes unis": ["Dubaï", "Abu Dhabi", "Sharjah", "Ajman"],
        "Espagne": ["Madrid", "Barcelone", "Valence", "Séville"],
        "États-Unis": ["New York", "Los Angeles", "Chicago", "Houston"],
        "France": ["Paris", "Lyon", "Marseille", "Toulouse"],
        "Ghana": ["Accra", "Kumasi", "Tamale", "Takoradi"],
        "Inde": ["Mumbai", "Delhi", "Bangalore", "Hyderabad"],
        "Italie": ["Rome", "Milan", "Naples", "Turin"],
        "Japon": ["Tokyo", "Osaka", "Nagoya", "Sapporo"],
        "Kenya": ["Nairobi", "Mombasa", "Kisumu", "Nakuru"],
        "Maroc": ["Casablanca", "Rabat", "Marrakech", "Fès"],
        "Mexique": ["Mexico", "Guadalajara", "Monterrey", "Puebla"],
        "Nigéria": ["Lagos", "Abuja", "Kano", "Port Harcourt"],
        "RDC": ["Kinshasa", "Lubumbashi", "Goma", "Bukavu"],
        "Royaume-Uni": ["Londres", "Manchester", "Birmingham", "Liverpool"],
        "Sénégal": ["Dakar", "Thiès", "Saint-Louis", "Mbour"],
        "Suisse": ["Zurich", "Genève", "Bâle", "Lausanne"],
        "Tanzanie": ["Dar es Salaam", "Dodoma", "Arusha", "Mwanza"],
        "Tunisie": ["Tunis", "Sfax", "Sousse", "Kairouan"],
        "Turquie": ["Istanbul", "Ankara", "Izmir", "Bursa"],
        "Uganda": ["Kampala", "Entebbe", "Gulu", "Jinja"]
    };

    function showMessage(text, isError) {
        if (!msgEl) return;
        msgEl.textContent = text || "";
        msgEl.className = "account-msg " + (isError ? "error" : "success");
    }

    function toText(value) {
        return value == null ? "" : String(value);
    }

    function escapeHtml(value) {
        return toText(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function formatMoney(value) {
        var amount = Number(value);
        if (!Number.isFinite(amount)) return "Prix sur demande";
        return amount.toLocaleString("fr-FR", {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }) + " USD";
    }

    function safeLinkUrl(value) {
        var raw = String(value || "").trim();
        if (!raw || /[\u0000-\u0020\u007f\\]/.test(raw) || /^\/\//.test(raw)) return "#";
        try {
            var parsed = new URL(raw, document.baseURI);
            var base = new URL(document.baseURI);
            if (parsed.username || parsed.password) return "#";
            return parsed.protocol === "https:" || (parsed.protocol === "http:" && parsed.origin === base.origin) ? raw : "#";
        } catch (error) { return "#"; }
    }

    function digitsOnly(value) {
        return toText(value).replace(/\D/g, "");
    }

    function whatsappUrl(phone, message) {
        return "https://wa.me/" + digitsOnly(phone) + "?text=" + encodeURIComponent(message || defaultWhatsappMessage);
    }

    function supportContactsMarkup() {
        return '<div class="bzz-account-support-grid">' + siteContacts.map(function (contact) {
            return '<a href="' + escapeHtml(whatsappUrl(contact.phone)) + '" target="_blank" rel="noopener">' +
                '<i class="fa fa-whatsapp"></i>' +
                '<span><strong>' + escapeHtml(contact.role) + '</strong><small>' + escapeHtml(contact.name) + ' - ' + escapeHtml(contact.label || contact.phone) + '</small></span>' +
            '</a>';
        }).join("") + '</div>';
    }

    function socialLinksMarkup() {
        return '<div class="bzz-account-social-links">' +
            '<a href="' + escapeHtml(safeLinkUrl(socialLinks.facebook.url)) + '" target="_blank" rel="noopener"><i class="fa fa-facebook"></i><span>' + escapeHtml(socialLinks.facebook.label) + '</span></a>' +
            '<a href="' + escapeHtml(safeLinkUrl(socialLinks.instagram.url)) + '" target="_blank" rel="noopener"><i class="fa fa-instagram"></i><span>' + escapeHtml(socialLinks.instagram.label) + '</span></a>' +
        '</div>';
    }

    function customerField(account, camelName, snakeName) {
        return toText(account[camelName] || account[snakeName]);
    }

    function setLoggedInView(on) {
        if (!guestView || !customerView) return;
        guestView.classList.toggle("hidden", on);
        customerView.classList.toggle("hidden", !on);
    }

    function fillProfile(account) {
        document.getElementById("profile-firstName").value = customerField(account, "firstName", "first_name");
        document.getElementById("profile-lastName").value = customerField(account, "lastName", "last_name");
        document.getElementById("profile-email").value = toText(account.email);
        document.getElementById("profile-phone").value = toText(account.phone);
        document.getElementById("profile-address1").value = toText(account.address1);
        document.getElementById("profile-address2").value = toText(account.address2);
        document.getElementById("profile-city").value = toText(account.city);
        document.getElementById("profile-country").value = toText(account.country);
    }

    function orderStatusLabel(status) {
        var labels = {
            nouvelle: "Nouvelle",
            confirmee: "Confirmée",
            en_preparation: "En préparation",
            en_livraison: "En livraison",
            livree: "Livrée",
            annulee: "Annulée"
        };
        return labels[status] || status;
    }

    function renderOrders(orders) {
        if (!ordersList) return;
        if (!orders || !orders.length) {
            ordersList.innerHTML = "<p>Aucune commande pour le moment.</p>";
            return;
        }
        ordersList.innerHTML = orders.map(function (order) {
            var total = order.total || 0;
            var status = order.status || "nouvelle";
            var number = order.number || order.order_number || ("#" + order.id);
            var date = order.createdAt || order.created_at || "";
            var history = Array.isArray(order.history) ? order.history : [];
            var delivery = [order.carrier, order.trackingNumber].filter(Boolean).join(" · ");
            return '<article class="bzz-account-order-card"><div class="order-item bzz-account-order-item">' +
                '<div><strong>' + escapeHtml(number) + '</strong><small>' + escapeHtml(date) + '</small></div>' +
                '<span class="bzz-account-status">' + escapeHtml(orderStatusLabel(status)) + '</span>' +
                '<b>' + escapeHtml(total) + ' $</b>' +
                (order.delivery && order.delivery.included ? '<p>Livraison à ' + escapeHtml(order.delivery.commune) + ' : ' + escapeHtml(order.delivery.fee) + ' USD inclus</p>' : '') +
                ((order.promotions && order.promotions.gifts) || []).map(function (gift) { return '<p>Cadeau offert : ' + escapeHtml(gift.label) + '</p>'; }).join('') +
                '</div>' +
                (delivery ? '<p class="bzz-account-delivery"><i class="fa fa-truck" aria-hidden="true"></i> <strong>Livraison :</strong> ' + escapeHtml(delivery) + '</p>' : '') +
                (history.length ? '<details class="bzz-account-order-history"><summary>Historique du suivi</summary><ol>' + history.map(function (entry) {
                    var entryDate = entry.createdAt || entry.created_at || entry.date || "";
                    var entryStatus = entry.toStatus || entry.status || "";
                    var entryDelivery = [entry.carrier, entry.trackingNumber].filter(Boolean).join(" · ");
                    return '<li><div><strong>' + escapeHtml(orderStatusLabel(entryStatus)) + '</strong>' + (entryDate ? '<time>' + escapeHtml(entryDate) + '</time>' : '') + '</div>' +
                        (entry.note ? '<p>' + escapeHtml(entry.note) + '</p>' : '') +
                        (entryDelivery ? '<small>' + escapeHtml(entryDelivery) + '</small>' : '') + '</li>';
                }).join('') + '</ol></details>' : '') +
                '</article>';
        }).join("");
    }

    function renderActivities(activities) {
        if (!activitiesList) return;
        if (!activities || !activities.length) {
            activitiesList.innerHTML = "<p>Aucune activité récente.</p>";
            return;
        }

        var labels = {
            register: "Inscription du compte",
            login: "Connexion",
            logout: "Déconnexion",
            profile_update: "Mise à jour profil",
            order_created: "Commande créée",
            order_status: "Statut de commande"
        };

        activitiesList.innerHTML = activities.map(function (item) {
            var action = labels[item.action] || item.action || "Activité";
            var details = item.details || "";
            var date = item.createdAt || "";
            return '<div class="order-item bzz-account-activity-item">' +
                '<strong>' + escapeHtml(action) + '</strong>' +
                (details ? ('<p>' + escapeHtml(details) + '</p>') : "") +
                '<small>' + escapeHtml(date) + '</small>' +
                "</div>";
        }).join("");
    }

    function renderFavorites(favorites) {
        if (!favoritesList) return;
        if (!favorites || !favorites.length) {
            favoritesList.innerHTML = '<div class="bzz-account-empty"><p>Aucun favori pour le moment.</p><a href="./shop.php">Explorer la boutique</a></div>';
            return;
        }

        favoritesList.innerHTML = favorites.map(function (product) {
            var price = product.price == null ? (product.priceLabel || "Prix sur demande") : formatMoney(product.price);
            return '<article class="bzz-account-favorite">' +
                '<div><strong>' + escapeHtml(product.name) + '</strong>' +
                '<span>' + escapeHtml(product.category || "Produit") + ' · ' + escapeHtml(price) + '</span></div>' +
                '<div class="bzz-account-favorite-actions">' +
                '<a href="./product-details.php?product=' + encodeURIComponent(product.id) + '">Voir le détail</a>' +
                '<button type="button" data-remove-favorite="' + escapeHtml(product.id) + '">Retirer</button>' +
                '</div></article>';
        }).join("");
    }

    function renderDashboardSummary(data) {
        if (!dashboardGreeting && !dashboardSummary) return;
        var customer = (data && data.customer) || {};
        var orders = (data && data.orders) || [];
        var favorites = (data && data.favorites) || [];
        var activities = (data && data.activities) || [];
        var firstName = customerField(customer, "firstName", "first_name").trim();
        var lastName = customerField(customer, "lastName", "last_name").trim();
        var fullName = (firstName + " " + lastName).trim();
        var greetingName = fullName || firstName || lastName || "Client";
        var latestOrder = orders.length ? (orders[0].number || orders[0].order_number || ("#" + orders[0].id)) : "Aucune";
        var latestActivity = activities.length ? (activities[0].details || activities[0].action || "Aucune activité") : "Aucune activité";

        if (dashboardGreeting) {
            dashboardGreeting.textContent = "Bonjour " + greetingName;
        }

        if (dashboardSummary) {
            dashboardSummary.innerHTML =
                '<div class="bzz-account-summary-grid">' +
                    '<article><i class="fa fa-shopping-bag"></i><span>Mes commandes</span><strong>' + orders.length + '</strong></article>' +
                    '<article><i class="fa fa-truck"></i><span>Suivi de commande</span><strong>' + escapeHtml(latestOrder) + '</strong></article>' +
                    '<article><i class="fa fa-heart-o"></i><span>Mes favoris</span><strong>' + favorites.length + '</strong></article>' +
                '</div>' +
                '<div class="bzz-account-action-grid">' +
                    '<a href="#orders-list"><i class="fa fa-shopping-bag"></i><span>Mes commandes</span></a>' +
                    '<a href="#profile-form"><i class="fa fa-user-o"></i><span>Mes informations</span></a>' +
                    '<a href="#favorites-list"><i class="fa fa-heart-o"></i><span>Mes favoris</span></a>' +
                    '<a href="#account-support-panel"><i class="fa fa-whatsapp"></i><span>Support WhatsApp</span></a>' +
                    '<a href="#activities-list"><i class="fa fa-clock-o"></i><span>Historique d achat</span></a>' +
                    '<button type="button" data-account-logout><i class="fa fa-sign-out"></i><span>Déconnexion</span></button>' +
                '</div>' +
                '<div id="account-support-panel" class="bzz-account-inline-panel">' +
                    '<div><span>Besoin d aide ?</span><h3>Support WhatsApp</h3><p>Un conseiller peut vous orienter sur les produits, la livraison ou le suivi de commande.</p></div>' +
                    supportContactsMarkup() +
                '</div>' +
                '<div class="bzz-account-inline-panel bzz-account-inline-panel--social">' +
                    '<div><span>Suivez-nous</span><h3>Réseaux sociaux</h3></div>' +
                    socialLinksMarkup() +
                '</div>';
        }
    }

    function loadAccount() {
        return api.account.me().then(function (data) {
            setLoggedInView(true);
            fillProfile(data.customer || {});
            renderOrders(data.orders || []);
            renderFavorites(data.favorites || []);
            renderActivities(data.activities || []);
            renderDashboardSummary(data || {});
            showMessage("Espace client chargé.", false);
        }).catch(function () {
            setLoggedInView(false);
            if (window.location.pathname.toLowerCase().indexOf("account.php") !== -1) {
                window.location.href = "./login.php";
            }
        });
    }

    function bindLogin() {
        if (!loginForm) return;
        loginForm.addEventListener("submit", function (event) {
            event.preventDefault();
            showMessage("");
            api.account.login({
                email: document.getElementById("login-email").value.trim(),
                password: document.getElementById("login-password").value
            }).then(function () {
                showMessage("Connexion réussie.", false);
                if (window.location.pathname.toLowerCase().indexOf("login.php") !== -1) {
                    window.location.href = "./account.php";
                    return;
                }
                return loadAccount();
            }).catch(function (error) {
                showMessage(error.message || "Échec de connexion.", true);
            });
        });
    }

    function fillCountryCitySelectors() {
        if (!regCountry || !regCitySelect || !regCityInput) return;
        var countries = Object.keys(countryCityMap).sort();
        regCountry.innerHTML = countries.map(function (country) {
            var selected = country === "RDC" ? " selected" : "";
            return '<option value="' + country + '"' + selected + ">" + country + "</option>";
        }).join("");
        refreshCityOptions();
    }

    function refreshCityOptions() {
        if (!regCountry || !regCitySelect || !regCityInput) return;
        var country = regCountry.value;
        var cities = countryCityMap[country] || [];
        regCitySelect.innerHTML = '<option value="">-- Choisir une ville --</option>' + cities.map(function (city) {
            return '<option value="' + city + '">' + city + "</option>";
        }).join("") + '<option value="__manual__">Autre ville (saisie manuelle)</option>';
        regCityInput.value = "";
        regCityInput.style.display = "none";
    }

    function bindRegister() {
        if (!registerForm) return;
        registerForm.addEventListener("submit", function (event) {
            event.preventDefault();
            showMessage("");
            var selectedCity = regCitySelect ? regCitySelect.value : "";
            var finalCity = selectedCity === "__manual__" ? (regCityInput ? regCityInput.value.trim() : "") : selectedCity;
            var finalCountry = regCountry ? regCountry.value : document.getElementById("reg-country").value.trim();
            if (!regLegal || !regLegal.checked) {
                showMessage("Vous devez accepter les conditions et la politique de confidentialité.", true);
                return;
            }

            api.account.register({
                firstName: document.getElementById("reg-firstName").value.trim(),
                lastName: document.getElementById("reg-lastName").value.trim(),
                email: document.getElementById("reg-email").value.trim(),
                phone: document.getElementById("reg-phone").value.trim(),
                address1: document.getElementById("reg-address1").value.trim(),
                city: finalCity,
                country: finalCountry,
                password: document.getElementById("reg-password").value,
                legalAccepted: true
            }).then(function () {
                showMessage("Compte créé et connecté.", false);
                window.location.href = "./account.php";
                return;
            }).catch(function (error) {
                showMessage(error.message || "Échec inscription.", true);
            });
        });
    }

    function bindProfileUpdate() {
        if (!profileForm) return;
        profileForm.addEventListener("submit", function (event) {
            event.preventDefault();
            showMessage("");
            api.account.update({
                firstName: document.getElementById("profile-firstName").value.trim(),
                lastName: document.getElementById("profile-lastName").value.trim(),
                phone: document.getElementById("profile-phone").value.trim(),
                address1: document.getElementById("profile-address1").value.trim(),
                address2: document.getElementById("profile-address2").value.trim(),
                city: document.getElementById("profile-city").value.trim(),
                country: document.getElementById("profile-country").value.trim()
            }).then(function () {
                showMessage("Profil mis à jour.", false);
                return loadAccount();
            }).catch(function (error) {
                showMessage(error.message || "Échec mise à jour profil.", true);
            });
        });
    }

    function bindLogout() {
        document.addEventListener("click", function (event) {
            var action = event.target.closest("[data-account-logout]");
            if (!action || action.id === "logout-btn") return;
            event.preventDefault();
            api.account.logout().then(function () {
                setLoggedInView(false);
                if (ordersList) ordersList.innerHTML = "";
                if (favoritesList) favoritesList.innerHTML = "";
                if (activitiesList) activitiesList.innerHTML = "";
                if (dashboardSummary) dashboardSummary.innerHTML = "";
                if (dashboardGreeting) dashboardGreeting.textContent = "Bonjour";
                showMessage("Déconnexion effectuée.", false);
                window.location.replace("./login.php");
            }).catch(function (error) {
                showMessage(error.message || "Échec de la déconnexion.", true);
            });
        });

        var logoutButtons = Array.prototype.slice.call(document.querySelectorAll("#logout-btn"));
        if (logoutButtons.length) {
            logoutButtons.forEach(function (button) {
                button.addEventListener("click", function () {
                    api.account.logout().then(function () {
                        setLoggedInView(false);
                        if (ordersList) ordersList.innerHTML = "";
                        if (favoritesList) favoritesList.innerHTML = "";
                        if (activitiesList) activitiesList.innerHTML = "";
                        if (dashboardSummary) dashboardSummary.innerHTML = "";
                        if (dashboardGreeting) dashboardGreeting.textContent = "Bonjour";
                        showMessage("Déconnexion effectuée.", false);
                        window.location.replace("./login.php");
                    }).catch(function (error) {
                        showMessage(error.message || "Échec de la déconnexion.", true);
                    });
                });
            });
            return;
        }
        if (!logoutBtn) return;
        logoutBtn.addEventListener("click", function () {
            api.account.logout().then(function () {
                setLoggedInView(false);
                if (ordersList) ordersList.innerHTML = "";
                if (favoritesList) favoritesList.innerHTML = "";
                if (activitiesList) activitiesList.innerHTML = "";
                if (dashboardSummary) dashboardSummary.innerHTML = "";
                if (dashboardGreeting) dashboardGreeting.textContent = "Bonjour";
                showMessage("Déconnexion effectuée.", false);
                window.location.replace("./login.php");
            }).catch(function (error) {
                showMessage(error.message || "Échec déconnexion.", true);
            });
        });
    }

    function bindFavorites() {
        document.addEventListener("click", function (event) {
            var button = event.target.closest("[data-remove-favorite]");
            if (!button || !api.favorites) return;
            event.preventDefault();
            button.disabled = true;
            api.favorites.remove(button.getAttribute("data-remove-favorite")).then(function (data) {
                renderFavorites(data.favorites || []);
                showMessage("Favori retiré.", false);
                return loadAccount();
            }).catch(function (error) {
                button.disabled = false;
                showMessage(error.message || "Impossible de retirer ce favori.", true);
            });
        });
    }

    function bindCountryCity() {
        if (regCountry) {
            regCountry.addEventListener("change", refreshCityOptions);
        }
        if (regCitySelect) {
            regCitySelect.addEventListener("change", function () {
                if (!regCityInput) return;
                if (regCitySelect.value === "__manual__") {
                    regCityInput.style.display = "block";
                    regCityInput.required = true;
                    regCityInput.focus();
                } else {
                    regCityInput.style.display = "none";
                    regCityInput.required = false;
                }
            });
        }
    }

    function bindSocialQuickActions() {
        if (whatsappRegisterBtn) {
            whatsappRegisterBtn.addEventListener("click", function () {
                var support = siteContacts.find(function (contact) { return contact.role === "Commandes"; }) || siteContacts[0];
                var target = support && digitsOnly(support.phone);
                if (!target) { showMessage("Le support WhatsApp est indisponible actuellement.", true); return; }
                var text = encodeURIComponent("Bonjour E-Digit Shop, je veux créer rapidement mon compte client.");
                window.open("https://wa.me/" + target + "?text=" + text, "_blank", "noopener,noreferrer");
            });
        }

        if (googleRegisterBtn) {
            googleRegisterBtn.addEventListener("click", function () {
                showMessage("La connexion Google est indisponible actuellement. Utilisez le formulaire de création de compte.", true);
            });
        }
    }

    function init() {
        if (!api || !api.account) {
            showMessage("API indisponible.", true);
            return;
        }

        var path = (window.location.pathname || "").toLowerCase();
        var isAccountPage = path.indexOf("account.php") !== -1;
        var isLoginPage = path.indexOf("login.php") !== -1;
        var isRegisterPage = path.indexOf("register.php") !== -1;

        fillCountryCitySelectors();
        bindCountryCity();
        bindSocialQuickActions();
        bindLogin();
        bindRegister();
        bindProfileUpdate();
        bindLogout();
        bindFavorites();

        if (isAccountPage) {
            loadAccount();
            return;
        }

        if (isLoginPage || isRegisterPage) {
            return;
        }
    }

    init();
})();
