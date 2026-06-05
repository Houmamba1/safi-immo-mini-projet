<?php

session_start();

require_once '../connexion/database.php';

try {

    if (!empty($_SESSION['user'])) {

        // si l'utilisateur connecté on va afficher leur propriété en premier 
        $user_id = $_SESSION['user']['id'];
        $user_role = $_SESSION['user']['role'];
        $sql = "SELECT p.*, pp.photo_path 
                FROM properties p 
                LEFT JOIN property_photos pp 
                    ON p.id = pp.property_id AND pp.is_main = 1
                ORDER BY 
                    (p.user_id = :user_id) DESC,
                    p.date_ajout DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
    } else {
        // si l'utilisateur n'est pas connecté on affiche les proprieté d'une maniére normale
        $sql = "SELECT p.*, pp.photo_path 
                FROM properties p 
                LEFT JOIN property_photos pp ON p.id = pp.property_id AND pp.is_main = 1 
                ORDER BY p.date_ajout DESC";

        $stmt = $pdo->query($sql);
    }

    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet">
    <!-- On retire script.js car on gère tout en PHP maintenant -->
    <!-- <script src="script.js"></script> -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <title>Safi Estates - Accueil</title>
</head>

<body>

    <!-- Header -->
    <header class="header" id="header">
        <nav class="nav container">
            <div class="nav__logo">
                <i data-lucide="home"></i>
                <span>Safi Immo</span>
            </div>

            <div class="nav__menu" id="nav--menu">
                <ul class="nav__list">
                    <li><a href="../affiche_property/index.php#Acceuil" class="nav__link">Accueil</a></li>
                    <li><a href="../affiche_property/index.php#services" class="nav__link">Services</a></li>
                    <li><a href="../affiche_property/index.php#Proprietes" class="nav__link">Propreties</a></li>
                    <li><a href="../affiche_property/index.php#apropos" class="nav__link">A propos</a></li>
                    <li><?php if (!empty($_SESSION['user'])) {
                        ?>
                            <a href="../connexion/deconnexion.php" class="nav__link">Deconnexion</a>
                        <?php } else { ?>
                            <a href="../connexion/sing_in.php" class="nav__link">Connexion</a>
                        <?php } ?>
                    </li>
                    <?php if (!empty($_SESSION['user']) && $user_role === "admin"): ?>
                        <li><a href="../admin/admin.php" class="nav__link">Admin</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <!-- nav close -->
                <div class="nav__close" id="nav--close">
                    <i class="ri-close-large-line"></i>
                </div>
            </div>
            <!-- nav toggle -->
            <div class="nav__Toggle" id="nav--Toggle">
                <i class="ri-apps-2-fill"></i>
            </div>
        </nav>
    </header>


    <section class="Acceuil" id="Acceuil">
        <div class="content">
            <div>
                <span>Trouvez votre maison de rêve à Safi</span>
                <h3>Des villas exclusives, des appartements vue mer et des riads authentiques</h3>
            </div>
        </div>

    </section>
    <section class="services" id="services">

        <div class="service-item">
            <div class="icon-circle">
                <i data-lucide="shield-check"></i>
            </div>
            <h3>Garantie Confiance</h3>
            <p>Tous nos biens sont vérifiés juridiquement</p>
        </div>


        </div>
        <div class="service-item">
            <div class="icon-circle">
                <i data-lucide="clock"></i>
            </div>

            <h3>Visites 7j/7</h3>
            <p>Réservez votre visite selon votre agenda.</p>


        </div>


        <div class="service-item">
            <div class="icon-circle">
                <i data-lucide="award"></i>
            </div>
            <h3>Expertise Locale</h3>
            <p>Une connaissance parfaite du marché de Safi.</p>

        </div>
    </section>

    <!--section : proprietes-->

    <section class="Proprietes" id="Proprietes">
        <div class="container-proprietes">

            <!--LA PARTIE MAIN  -->
            <main class="proprietes-result">
                <div class="proprietes-header">
                    <div>
                        <h2>Propriétés disponibles</h2>
                        <p>Découvrez notre sélection exclusive</p>
                    </div>

                    <div>
                        <?php if (!empty($_SESSION['user'])) { ?>
                            <a href="../ajout_property/form.php"> + Ajouter un bien</a>
                        <?php } else {
                        ?><a href="../connexion/sing_in.php"> + Ajouter un bien</a>
                        <?php
                        }
                        ?>
                    </div>



                </div>

                <div id="property-grid" class="property-grid">
                    <!-- Injection PHP des propriétés -->
                    <?php if (count($properties) > 0): ?>
                        <?php foreach ($properties as $property): ?>
                            <?php
                            // Préparation des données pour l'affichage
                            $imagePath = !empty($property['photo_path']) ? '../uploads/' . $property['photo_path'] : 'https://static.vecteezy.com/ti/vecteur-libre/p1/7872974-fichier-introuvable-illustration-avec-personnes-confuses-tenant-grosse-loupe-recherche-aucun-resultat-donnees-introuvables-concept-peut-etre-utilise-pour-site-web-landing-page-animation-etc-vectoriel.jpg';
                            $priceDisplay = '';
                            if ($property['status'] === 'rent') {
                                $period = ($property['rent_period'] === 'month') ? '/Mois' : '/Jour';
                                $priceDisplay = number_format($property['rent_price'], 0, ',', ' ') . ' MAD ' . $period;
                            } else {
                                $priceDisplay = number_format($property['sale_price'], 0, ',', ' ') . ' MAD';
                            }
                            ?>
                            <div class="property-card">
                                <div class="card-image-container">
                                    <img src="<?php echo htmlspecialchars($imagePath); ?>"
                                        alt="<?php echo htmlspecialchars($property['property_type']); ?>" class="card-image">
                                    <div class="card-badge">
                                        <?php echo ($property['status'] === 'rent') ? 'A Louer' : 'A Vendre'; ?>
                                    </div>
                                    <button class="favorite-btn"><i data-lucide="heart"></i></button>
                                </div>
                                <div class="card-content">
                                    <div class="card-price">
                                        <?php echo $priceDisplay; ?>
                                    </div>
                                    <h3 class="card-title">
                                        <?php echo htmlspecialchars(ucfirst($property['property_type']) . ' à ' . $property['location']); ?>
                                    </h3>
                                    <div class="card-location">
                                        <i data-lucide="map-pin" style="width:16px; height:16px;"></i>
                                        <?php echo htmlspecialchars($property['location']); ?>
                                    </div>
                                    <div class="card-features">
                                        <div class="feature"><i data-lucide="bed"></i>
                                            <?php echo $property['rooms']; ?> Ch.
                                        </div>
                                        <div class="feature"><i data-lucide="bath"></i>
                                            <?php echo $property['bathrooms']; ?> Sdb
                                        </div>
                                        <div class="feature"><i data-lucide="maximize"></i>
                                            <?php echo $property['surface']; ?> m²
                                        </div>
                                    </div>
                                    <div class="card-footer">

                                        <a href="details.php?id=<?php echo $property['id']; ?>" class="card-btn">
                                            Voir Détails
                                        </a>

                                        <?php if (!empty($_SESSION['user']) && $_SESSION['user']['id'] == $property['user_id']): ?>

                                            <a href="../ajout_property/modifier_property.php?id=<?php echo $property['id']; ?>"
                                                class="btn btn-primary " title="Modifier">
                                                <i class="ri-edit-2-fill"></i>
                                            </a>

                                            <a href="#"
                                                class="btn btn-danger" onclick="confirmAction('../affiche_property/delete_property.php?id=<?= (int)$property['id'] ?>', 'Voulez-vous vraiment supprimer cette propriété ?');"  title="Supprimer">
                                                <i class="ri-delete-bin-6-fill"></i>
                                            </a>


                                        <?php endif; ?>

                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Aucune propriété trouvée pour le moment.</p>
                    <?php endif; ?>
                </div>
        </div>

    </section>




    <section id="apropos" class="Apropos">
        <div class="content1">
            <h3>L'Excellence Immobilière</h3>
            <p>Une agence dédiée à votre satisfaction et à la valorisation de votre patrimoine.</p>
        </div>

        <div class="content2">
            <div class="NotreMission">
                <div class="icon-Notremission">
                    <i data-lucide="anchor"></i>
                </div>

                <h3>Notre Mission</h3>
                <p>Découvrez l'élégance de Safi. Nous connectons les rêves de nos clients avec les plus belles vues sur
                    l'Atlantique. Nous vous accompagnons de la première visite jusqu'à la remise des clés.</p>

                <div class="infos">
                    <div class="stat-item">
                        <h3>150+</h3>
                        <p>Ventes</p>
                    </div>
                    <div class="stat-item">
                        <h3>98%</h3>
                        <p>Clients Heureux</p>
                    </div>
                </div>

                <a href="#" class="btn-savoir-plus">En savoir plus</a>
            </div>

            <div class="SafiLiving">
                <div class="text-content">
                    <h3>Safi Living</h3>
                    <p>Entre poterie traditionnelle et villas modernes, vivez l'expérience unique de la capitale de la
                        céramique.
                        Investir à Safi, c'est choisir une ville en plein essor au charme authentique.</p>
                </div>
                <br>
                <div class="add">
                    <p> ✔ Climat doux toute l'année</p>
                    <p> ✔ Plages magnifiques
                    </p>
                    <p> ✔ Coût de vie attractif</p>
                </div>

            </div>
        </div>
    </section>


    <!--section :contact-->
    <section id="contact" class="contact">
        <div class="contact1">
            <div class="contact_logo">
                <div class="logo-text">
                    <i data-lucide="home"></i>
                    <span>Safi Immo</span>
                </div>
                <p>Votre partenaire immobilier de confiance.</p>
            </div>
            <div class="email">
                <h3>Restez informés</h3>
                <p>Recevez les dernières offres en exclusivité.</p>
                <form>
                    <input type="email" placeholder="Votre email..." class="email_personne">
                    <button class="button-personne">
                        <i data-lucide="move-right" class="icon-arrow"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="contact2">

            <div class="contact-info">
                <h3>Contact</h3>
                <diV class="contact-item">
                    <div>
                        <span> ⚲ 123 Bd Hassan II,Safi,Morocco</span>
                    </div>
                    <div>
                        <span>☎ +212524123456</span>
                    </div>
                    <div>
                        <span>✉ safiestates7@gmail.com</span>
                    </div>
                </diV>
            </div>

            <div class="LiensRapides">
                <h3>Liens Rapides</h3>
                <div class="links-list">

                    <div>
                        <a href="#"> • Nos Agences</a>
                    </div>
                    <div>
                        <a href="#">• Carrières</a>
                    </div>
                    <div>
                        <a href="#">• Mentions Légales</a>
                    </div>
                    <div>
                        <a href="#">• Politique de Confidentialité</a>
                    </div>
                </div>
            </div>

            <div class="message-form">
                <h3>Envoyez-nous un message</h3>
                <div class="input_contact">
                    <input type="text" placeholder="Nom complet" class="form-input">
                    <textarea placeholder="Votre message..." class="form-input"></textarea>
                    <button class="btn-envoyer">Envoyer</button>
                </div>
            </div>

        </div>



    </section>
    <!-- Toast Container -->
    <div id="toast-container" class="toast-container"></div>

    <!-- Custom Confirm Modal -->
    <div id="custom-confirm" class="custom-modal-overlay">
        <div class="custom-modal">
            <div class="modal-icon"><i data-lucide="alert-triangle"></i></div>
            <h3>Confirmation</h3>
            <p id="confirm-message">Êtes-vous sûr ?</p>
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeConfirm()">Annuler</button>
                <button class="btn-confirm" id="confirm-btn">Oui, continuer</button>
            </div>
        </div>
    </div>



    <!-- Chat Widget -->
    <div class="chat-widget" id="chatWidget">
        <div class="chat-header" id="chatHeader">
            <div class="chat-title">
                <i data-lucide="message-square"></i>
                <span>SafiEstates Assistant</span>
            </div>
            <button class="chat-close" id="chatClose">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message bot">
                <div class="message-content">Bonjour ! Je suis votre conseiller logement pour Safi. Quel type de logement cherchez-vous ? (appartement, villa, riad, studio)</div>
            </div>
        </div>
        <div class="chat-input-area">
            <input type="text" id="chatInput" placeholder="Écrivez votre message..." class="chat-input">
            <button class="chat-send" id="chatSend">
                <i data-lucide="send"></i>
            </button>
        </div>
    </div>

    <button class="chat-toggle" id="chatToggle">
        <i data-lucide="message-circle" style="width: 28px; height: 28px;"></i>
    </button>

    <script>
        // Initialisation des icônes Lucide
        lucide.createIcons();

        // Gestion du menu mobile (copié depuis details.php)
        document.addEventListener("DOMContentLoaded", () => {
            const navMenu = document.getElementById("nav--menu"),
                navToggle = document.getElementById("nav--Toggle"),
                navClose = document.getElementById("nav--close");

            if (navToggle) {
                navToggle.addEventListener("click", () => {
                    navMenu.classList.add("show--menu");
                });
            }

            if (navClose) {
                navClose.addEventListener("click", () => {
                    navMenu.classList.remove("show--menu");
                });
            }

            // Fermer le menu au clic sur un lien
            const navLink = document.querySelectorAll(".nav__link");
            const linkAction = () => {
                const navMenu = document.getElementById("nav--menu");
                navMenu.classList.remove("show--menu");
            };
            navLink.forEach(n => n.addEventListener("click", linkAction));

            // --- Logique du Chatbot : Conseiller Immobilier Interactif ---
            const chatToggle = document.getElementById("chatToggle");
            const chatWidget = document.getElementById("chatWidget");
            const chatCloseBtn = document.getElementById("chatClose");
            const chatSendBtn = document.getElementById("chatSend");
            const chatInputArea = document.getElementById("chatInput");
            const chatMessagesBox = document.getElementById("chatMessages");

            let searchCriteria = {
                property_type: null,
                status: null,
                rent_price_max: null,
                sale_price_max: null,
                surface_min: null,
                rooms_min: null,
                bathrooms_min: null,
                shower_min: null,
                floor: null,
                furnished: null,
                availability_after: null,
                amenities: []
            };

            // État pour savoir où on en est dans la conversation
            let chatStep = 0;
            if (chatToggle && chatWidget && chatCloseBtn) {
                // Ouverture du chat

                chatToggle.addEventListener("click", () => {
                    chatWidget.classList.add("chat-active");
                    chatToggle.style.display = "none";
                });

                // Fermeture du chat
                chatCloseBtn.addEventListener("click", () => {
                    chatWidget.classList.remove("chat-active");
                    chatToggle.style.display = "flex";
                });

                // Fonction pour ajouter un message à l'UI
                const appendMessage = (text, sender) => {
                    const msgDiv = document.createElement("div");
                    msgDiv.className = `message ${sender}`;
                    msgDiv.innerHTML = `<div class="message-content">${text}</div>`;
                    chatMessagesBox.appendChild(msgDiv);
                    chatMessagesBox.scrollTop = chatMessagesBox.scrollHeight;
                };

                const executeSearch = () => {
                    const finalJson = {
                        "property_type": searchCriteria.property_type,
                        "status": searchCriteria.status,
                        "rent_price_max": searchCriteria.rent_price_max,
                        "sale_price_max": searchCriteria.sale_price_max,
                        "surface_min": searchCriteria.surface_min,
                        "rooms_min": searchCriteria.rooms_min,
                        "bathrooms_min": searchCriteria.bathrooms_min,
                        "shower_min": searchCriteria.shower_min,
                        "floor": searchCriteria.floor,
                        "furnished": searchCriteria.furnished,
                        "availability_after": searchCriteria.availability_after,
                        "amenities": searchCriteria.amenities
                    };

                    // Construction d'une phrase naturelle pour récapituler la recherche
                    let typeMap = {
                        'apartment': 'appartement',
                        'villa': 'villa',
                        'riad': 'riad',
                        'studio': 'studio'
                    };
                    let actionMap = {
                        'rent': 'à louer',
                        'sale': 'à acheter'
                    };
                    let phrase = `Je lance la recherche d'${typeMap[finalJson.property_type]} ${actionMap[finalJson.status]}`;

                    let conds = [];

                    // Après
                    if (finalJson.rent_price_max !== null && finalJson.rent_price_max !== undefined)
                        conds.push(`un budget max de ${finalJson.rent_price_max} MAD`);
                    if (finalJson.sale_price_max !== null && finalJson.sale_price_max !== undefined)
                        conds.push(`un budget max de ${finalJson.sale_price_max} MAD`);
                    if (finalJson.surface_min) conds.push(`au moins ${finalJson.surface_min} m²`);
                    if (finalJson.rooms_min) conds.push(`au moins ${finalJson.rooms_min} chambres`);
                    if (finalJson.furnished === "yes") conds.push(`meublé`);
                    if (finalJson.furnished === "no") conds.push(`non meublé`);
                    if (finalJson.availability_after) conds.push(`disponible à partir du ${finalJson.availability_after}`);

                    if (conds.length > 0) phrase += ` avec ` + conds.join(', ');

                    if (finalJson.amenities && finalJson.amenities.length > 0) {
                        phrase += ` et les commodités suivantes : ` + finalJson.amenities.join(', ');
                    }
                    phrase += `.<br><small style="color:#777;">(Les critères non spécifiés ne sont pas filtrés).</small>`;

                    const reply = phrase;
                    setTimeout(() => {
                        appendMessage(reply, "bot");
                        appendMessage("Recherche en cours...", "bot");

                        // Envoi de la requête
                        fetch('chat_search.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify(finalJson)
                            })
                            .then(response => response.json())
                            .then(res => {
                                if (res.data && res.data.length > 0) {
                                    let html = `<b>J'ai trouvé ${res.data.length} logement(s) correspondant(s) :</b><br><br>`;
                                    res.data.forEach(prop => {
                                        html += `
                                    <div style="background: white; border: 1px solid #eee; padding: 10px; border-radius: 8px; font-size: 13px; margin-bottom: 10px;">
                                        <div style="margin-bottom: 4px;">🏠 <b>Type:</b> ${prop.type}</div>
                                        <div style="margin-bottom: 4px;">💰 <b>Statut:</b> ${prop.status}</div>
                                        <div style="margin-bottom: 4px;">💵 <b>Prix:</b> ${prop.price}</div>
                                        <div style="margin-bottom: 4px;">📐 <b>Surface:</b> ${prop.surface}</div>
                                        <div style="margin-bottom: 4px;">🛏️ <b>Chambres:</b> ${prop.rooms}</div>
                                        <div style="margin-bottom: 4px;">🚿 <b>Sdb:</b> ${prop.bathrooms}</div>
                                        <div style="margin-bottom: 4px;">🏢 <b>Étage:</b> ${prop.floor || '-'}</div>
                                        <div style="margin-bottom: 4px;">🪑 <b>Meublé:</b> ${prop.furnished}</div>
                                        <div style="margin-bottom: 4px;">📅 <b>Dispo le:</b> ${prop.availability}</div>
                                        <div style="margin-bottom: 4px;">⭐ <b>Commodités:</b> ${prop.amenities}</div>
                                        <div style="margin-top: 8px; text-align: center;">
                                            <a href="details.php?id=${prop.id}" style="background: #007bff; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; display: inline-block;">Voir les détails</a>
                                        </div>
                                    </div>
                                    `;
                                    });
                                    appendMessage(html, "bot");
                                } else {
                                    let html = `❌ Aucun logement ne correspond exactement à vos critères.<br><br>`;
                                    if (res.blocking && res.blocking.length > 0) {
                                        html += `<b>Critères bloquants :</b><ul style="margin-left: 15px; margin-top: 5px; margin-bottom: 10px;">`;
                                        res.blocking.forEach(b => {
                                            html += `<li>${b}</li>`;
                                        });
                                        html += `</ul>`;
                                    }
                                    if (res.suggestions && res.suggestions.length > 0) {
                                        html += `<b>Suggestions :</b><ul style="margin-left: 15px; margin-top: 5px; margin-bottom: 10px;">`;
                                        res.suggestions.forEach(s => {
                                            html += `<li>${s}</li>`;
                                        });
                                        html += `</ul>`;
                                    }
                                    if ((!res.blocking || res.blocking.length === 0) && (!res.suggestions || res.suggestions.length === 0)) {
                                        html += `Voulez-vous élargir votre recherche ?`;
                                    }
                                    appendMessage(html, "bot");
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                appendMessage("Il y a eu une erreur lors de la recherche dans la base de données.", "bot");
                            });

                        // Ne pas réinitialiser la recherche ici, mais passer à l'étape 8
                        setTimeout(() => {
                            appendMessage("Voulez-vous faire une nouvelle recherche ? (oui / non)", "bot");
                        }, 800);

                        chatStep = 8;
                    }, 500);
                }

                // Fonction de validation en temps réel
                const validateCriterion = async (field, value, nextStepFunc, retryReply) => {
                    const newCriterion = {
                        field,
                        value
                    };
                    appendMessage("<i>Vérification des disponibilités...</i>", "bot");

                    try {
                        const response = await fetch('validate_criteria.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                criteria: searchCriteria,
                                newCriterion
                            })
                        });
                        const res = await response.json();

                        // Enlever le message "Vérification..." (c'est le dernier élément enfant ajouté, ou on peut juste le cacher, simplifions en cherchant le dernier i)
                        const lastMsg = chatMessagesBox.lastElementChild;
                        if (lastMsg && lastMsg.innerHTML.includes("Vérification")) {
                            chatMessagesBox.removeChild(lastMsg);
                        }

                        if (res.valid) {
                            // C'est valide, on sauvegarde dans nos critères
                            if (field === 'amenities') {
                                if (Array.isArray(value)) {
                                    searchCriteria.amenities.push(...value);
                                } else {
                                    searchCriteria.amenities.push(value);
                                }
                            } else {
                                searchCriteria[field] = value;
                            }

                            // On passe à l'étape suivante
                            nextStepFunc();
                        } else {
                            // Refusé par la bdd
                            let html = `❌ ${res.message}<br><br><b>${res.suggestion}</b><br><br>${retryReply}`;
                            setTimeout(() => appendMessage(html, "bot"), 300);
                        }
                    } catch (err) {
                        console.error(err);
                        const lastMsg = chatMessagesBox.lastElementChild;
                        if (lastMsg && lastMsg.innerHTML.includes("Vérification")) chatMessagesBox.removeChild(lastMsg);

                        // Fail open
                        if (field === 'amenities') {
                            if (Array.isArray(value)) searchCriteria.amenities.push(...value);
                            else searchCriteria.amenities.push(value);
                        } else {
                            searchCriteria[field] = value;
                        }
                        nextStepFunc();
                    }
                };

                // Logique de réponse de l'assistant
                const handleBotResponse = async (userText) => {
                    const lowerText = userText.toLowerCase();
                    let reply = "";

                    switch (chatStep) {
                        case 0:
                            if (lowerText.match(/appart/i)) searchCriteria.property_type = "appartement";
                            else if (lowerText.match(/maison|villa/i)) searchCriteria.property_type = "villa";
                            else if (lowerText.match(/riad/i)) searchCriteria.property_type = "riad";
                            else if (lowerText.match(/studio/i)) searchCriteria.property_type = "studio";

                            if (!searchCriteria.property_type) {
                                reply = "Je n'ai pas compris. Quel type de logement cherchez-vous à Safi ? (villa, appartement, riad, studio)";
                            } else {
                                chatStep = 1;
                                reply = "Souhaitez-vous louer ou acheter ce logement ?";
                            }
                            break;

                        case 1:
                            // Question 2 : Status
                            if (lowerText.match(/louer|location/i)) searchCriteria.status = "rent";
                            else if (lowerText.match(/acheter|vente|achat/i)) searchCriteria.status = "sale";

                            if (!searchCriteria.status) {
                                reply = "Je n'ai pas compris. Souhaitez-vous louer ou acheter ce logement ?";
                            } else {
                                chatStep = 2;
                                reply = "Quel est votre budget maximum ? (ex: 5000, ou répondez 'peu importe')";
                            }
                            break;

                        case 2:
                            // Question 3 : Budget (rent_price_max ou sale_price_max)
                            const budgetMatch = lowerText.replace(/\s/g, '').match(/(\d+)/);
                            if (budgetMatch) {
                                const amount = parseInt(budgetMatch[1], 10);
                                const field = searchCriteria.status === "rent" ? "rent_price_max" : "sale_price_max";

                                await validateCriterion(field, amount, () => {
                                    chatStep = 3;
                                    setTimeout(() => appendMessage("Combien de chambres minimum souhaitez-vous ? (ex: 3, ou 'peu importe')", "bot"), 400);
                                }, "Quel est votre budget maximum ? (ex: 5000, ou répondez 'peu importe')");
                                return; // Stop pour attendre asynchrone
                            } else {
                                chatStep = 3;
                                reply = "Combien de chambres minimum souhaitez-vous ? (ex: 3, ou 'peu importe')";
                            }
                            break;

                        case 3:
                            // Question 4 : Chambres
                            const roomsMatch = lowerText.match(/(\d+)/);
                            if (roomsMatch) {
                                const rooms = parseInt(roomsMatch[1], 10);
                                await validateCriterion("rooms_min", rooms, () => {
                                    chatStep = 4;
                                    setTimeout(() => appendMessage("Quelle est la surface minimale que vous souhaitez (en m²) ? (ou 'peu importe')", "bot"), 400);
                                }, "Combien de chambres minimum souhaitez-vous ? (ex: 3, ou 'peu importe')");
                                return;
                            } else {
                                chatStep = 4;
                                reply = "Quelle est la surface minimale que vous souhaitez (en m²) ? (ou 'peu importe')";
                            }
                            break;

                        case 4:
                            // Question 5 : Surface
                            const hasValidCriteria = (
                                searchCriteria.rent_price_max !== null ||
                                searchCriteria.sale_price_max !== null ||
                                searchCriteria.rooms_min !== null ||
                                searchCriteria.surface_min !== null
                            );
                            if (!hasValidCriteria) {
                                reply = "Il me faut au moins un budget, une surface ou un nombre de chambres pour faire une bonne recherche. Quelle surface minimum voulez-vous ?";
                            } else {
                                chatStep = 5;
                                reply = "Quelles commodités ou quels équipements voulez-vous ? (ex: piscine, jardin, parking, wifi... ou 'aucun')";
                            }

                        case 5:
                            // Question 6 : Commodités (Amenities)
                            const possibleEquips = ["piscine", "jardin", "wifi", "parking", "climatisation", "ascenseur", "balcon", "garage", "terrasse", "sécurité", "securite"];
                            let foundAmenities = [];
                            possibleEquips.forEach(eq => {
                                if (lowerText.includes(eq) && !searchCriteria.amenities.includes(eq)) {
                                    foundAmenities.push(eq === 'securite' ? 'sécurité' : eq);
                                }
                            });
                            if (lowerText.includes("mer") || lowerText.includes("vue")) {
                                if (!searchCriteria.amenities.includes("vue sur la mer")) foundAmenities.push("vue sur la mer");
                            }

                            if (foundAmenities.length > 0) {
                                await validateCriterion("amenities", foundAmenities, () => {
                                    chatStep = 6;
                                    setTimeout(() => appendMessage("Le logement doit-il être meublé ? (oui / non / peu importe)", "bot"), 400);
                                }, "Quelles commodités ou quels équipements voulez-vous ? (ex: piscine, jardin, parking, wifi... ou 'aucun')");
                                return;
                            } else {
                                chatStep = 6;
                                reply = "Le logement doit-il être meublé ? (oui / non / peu importe)";
                            }
                            break;

                        case 6:
                            // Question 7 : Meublé
                            if (lowerText.includes('oui')) searchCriteria.furnished = "yes";
                            else if (lowerText.includes('non') && !lowerText.includes('peu importe')) searchCriteria.furnished = "no";

                            chatStep = 7;
                            reply = "À partir de quelle date le logement doit-il être disponible ? (Format YYYY-MM-DD, ou répondez 'dès que possible')";
                            break;

                        case 7:
                            // Question 8 : Date
                            const dateMatch = lowerText.match(/(\d{4}-\d{2}-\d{2})/);
                            if (dateMatch) searchCriteria.availability_after = dateMatch[1];

                            // On a tout collecté, on peut faire la recherche
                            executeSearch();
                            return; // empêcher le setTimeout générique

                        case 8:
                            // Étape finale : Relancer une recherche ou terminer
                            if (lowerText.includes("oui") || lowerText.includes("ouai") || lowerText.includes("yes") || lowerText.includes("d'accord")) {
                                // Réinitialiser tous les critères
                                searchCriteria = {
                                    property_type: null,
                                    status: null,
                                    rent_price_max: null,
                                    sale_price_max: null,
                                    surface_min: null,
                                    rooms_min: null,
                                    bathrooms_min: null,
                                    shower_min: null,
                                    floor: null,
                                    furnished: null,
                                    availability_after: null,
                                    amenities: []
                                };
                                chatStep = 1; // On passe la vérification type
                                reply = "Parfait, on recommence ! Quel type de logement cherchez-vous à Safi ? (villa, apartment, riad, studio)";
                                chatStep = 0;
                            } else if (lowerText.includes("non") || lowerText.includes("merci") || lowerText.includes("stop") || lowerText.includes("no")) {
                                chatStep = 9; // Fin
                                reply = "Très bien. Je reste à votre disposition si vous avez d'autres questions. À bientôt sur Safi Estates !";
                            } else {
                                reply = "Je n'ai pas compris. Voulez-vous faire une nouvelle recherche ? (oui / non)";
                            }
                            break;

                        case 9:
                            if (lowerText.includes("oui") || lowerText.includes("nouvelle") || lowerText.includes("recherche")) {
                                chatStep = 0;
                                reply = "Quel type de logement cherchez-vous à Safi ? (villa, apartment, riad, studio)";
                            } else {
                                reply = "Notre conversation est terminée. Pour recommencer, dites 'oui' ou 'nouvelle recherche'.";
                            }
                            break;
                    }

                    setTimeout(() => {
                        appendMessage(reply, "bot");
                    }, 500);
                };

                // Gérer l'envoi du message par l'utilisateur
                const sendChatMessage = () => {
                    const text = chatInputArea.value.trim();
                    if (text === "") return;

                    // Afficher message utilisateur
                    appendMessage(text, "user");
                    chatInputArea.value = "";

                    // Traiter la réponse du bot
                    handleBotResponse(text);
                };

                // Événements d'envoi
                chatSendBtn.addEventListener("click", sendChatMessage);
                chatInputArea.addEventListener("keypress", (e) => {
                    if (e.key === "Enter") {
                        sendChatMessage();
                    }
                });
            }
        });
        // --- Toast & Modal Logic ---
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;

            let icon = type === 'success' ? 'check-circle' : 'info';

            toast.innerHTML = `
                <i data-lucide="${icon}"></i>
                <span>${message}</span>
            `;

            container.appendChild(toast);
            lucide.createIcons({
                root: toast
            });

            setTimeout(() => toast.classList.add('show'), 10);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        let confirmUrl = '';

        function confirmAction(url, message) {
            confirmUrl = url;
            document.getElementById('confirm-message').textContent = message;
            document.getElementById('custom-confirm').classList.add('show');
        }

        function closeConfirm() {
            document.getElementById('custom-confirm').classList.remove('show');
            confirmUrl = '';
        }

        document.getElementById('confirm-btn').addEventListener('click', () => {
            if (confirmUrl) {
                window.location.href = confirmUrl;
            }
        });
    </script>

</body>

</html>