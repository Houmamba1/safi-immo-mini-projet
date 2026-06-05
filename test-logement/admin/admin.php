<?php
session_start();
require_once '../connexion/database.php';

// Vérification connexion
if (empty($_SESSION['user'])) {
    header('Location: ../connexion/sing_in.php');
    exit;
}

// Vérification rôle admin
if ($_SESSION['user']['role'] !== 'admin') {
    die("Accès refusé : cette page est réservée à l'administrateur.");
}

try {
    // Récupérer tous les utilisateurs
    $usersStmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer toutes les propriétés avec utilisateur + photo principale
    $propertiesStmt = $pdo->query("
        SELECT 
            p.*, 
            u.nom AS user_nom,
            u.email AS user_email,
            pp.photo_path
        FROM properties p
        INNER JOIN users u ON p.user_id = u.id
        LEFT JOIN property_photos pp 
            ON p.id = pp.property_id AND pp.is_main = 1
        ORDER BY p.date_ajout DESC
    ");
    $properties = $propertiesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// Calcul des statistiques
$totalUsers = count($users);
$totalProperties = count($properties);
$totalRent = 0;
$totalSale = 0;
foreach ($properties as $p) {
    if ($p['status'] === 'rent') $totalRent++;
    else $totalSale++;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion utilisateurs et propriétés</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <script src="https://unpkg.com/lucide@latest"></script>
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
                    <li><a href="../affiche_property/index.php#Proprietes" class="nav__link">Propriétés</a></li>
                    <li><a href="../affiche_property/index.php#apropos" class="nav__link">A propos</a></li>
                    <li><a href="../connexion/deconnexion.php" class="nav__link">Déconnexion</a></li>
                    <li><a href="admin.php" class="nav__link">Admin</a></li>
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

    <div class="admin-container">
        <div class="admin-header">
            <div>
                <h1>Tableau de bord Administrateur</h1>
                <p>Gérez vos utilisateurs et propriétés en toute simplicité.</p>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="admin-stats">
            <div class="stat-card">
                <div class="stat-icon users-icon"><i data-lucide="users"></i></div>
                <div class="stat-info">
                    <h3><?= $totalUsers ?></h3>
                    <p>Utilisateurs Inscrits</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon properties-icon"><i data-lucide="home"></i></div>
                <div class="stat-info">
                    <h3><?= $totalProperties ?></h3>
                    <p>Propriétés Publiées</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rent-icon"><i data-lucide="key"></i></div>
                <div class="stat-info">
                    <h3><?= $totalRent ?></h3>
                    <p>À Louer</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon sale-icon"><i data-lucide="dollar-sign"></i></div>
                <div class="stat-info">
                    <h3><?= $totalSale ?></h3>
                    <p>À Vendre</p>
                </div>
            </div>
        </div>

        <section class="section">
            <div class="section-header">
                <h2>Gestion des utilisateurs</h2>
                <p>Consultez les informations et gérez les accès.</p>
            </div>

            <?php if ($totalUsers > 0): ?>
                <div class="table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><span class="id-badge">#<?= (int)$user['id'] ?></span></td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar"><i data-lucide="user"></i></div>
                                            <span><?= htmlspecialchars($user['nom']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $user['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                                            <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-icon btn-info" onclick="showUserInfo('<?= htmlspecialchars(addslashes($user['nom'])) ?>', '<?= htmlspecialchars(addslashes($user['email'])) ?>', '<?= htmlspecialchars($user['role']) ?>', '<?= (int)$user['id'] ?>')" title="Voir les infos">
                                                <i data-lucide="info"></i>
                                            </button>
                                            <button class="btn-icon btn-view" onclick="filterProperties(<?= (int)$user['id'] ?>)" title="Voir ses propriétés">
                                                <i data-lucide="eye"></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                                <a href="#" onclick="confirmAction('../admin/edit_role.php?id=<?= (int)$user['id'] ?>', 'Voulez-vous vraiment changer le rôle de cet utilisateur ?')" class="btn-icon btn-role" title="Changer le rôle">
                                                    <i data-lucide="shield-alert"></i>
                                                </a>
                                                <a href="#"
                                                    class="btn-icon btn-delete"
                                                    onclick="confirmAction('delete_user.php?id=<?= (int)$user['id'] ?>', 'Voulez-vous vraiment supprimer cet utilisateur ? Toutes ses propriétés seront aussi supprimées.');"
                                                    title="Supprimer l'utilisateur">
                                                    <i data-lucide="trash-2"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 13px; margin-left: 10px;">Vous-même</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i data-lucide="users"></i>
                    <p>Aucun utilisateur trouvé.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="section">
            <div class="section-header">
                <h2>Gestion des propriétés</h2>
                <p>Modifiez ou supprimez les annonces immobilières.</p>
                <button id="reset-filter" class="btn-reset-filter" style="display: none;" onclick="resetFilter()">
                    <i data-lucide="x"></i> Afficher toutes les propriétés
                </button>
            </div>

            <?php if ($totalProperties > 0): ?>
                <div class="property-grid" id="admin-property-grid">
                    <?php foreach ($properties as $property): ?>
                        <?php
                        $imagePath = !empty($property['photo_path'])
                            ? '../uploads/' . $property['photo_path']
                            : 'https://static.vecteezy.com/ti/vecteur-libre/p1/7872974-fichier-introuvable-illustration-avec-personnes-confuses-tenant-grosse-loupe-recherche-aucun-resultat-donnees-introuvables-concept-peut-etre-utilise-pour-site-web-landing-page-animation-etc-vectoriel.jpg';

                        if ($property['status'] === 'rent') {
                            $period = ($property['rent_period'] === 'month') ? '/Mois' : '/Jour';
                            $priceDisplay = number_format($property['rent_price'], 0, ',', ' ') . ' MAD ' . $period;
                            $statusLabel = 'À louer';
                        } else {
                            $priceDisplay = number_format($property['sale_price'], 0, ',', ' ') . ' MAD';
                            $statusLabel = 'À vendre';
                        }
                        ?>
                        <div class="property-card" data-user-id="<?= (int)$property['user_id'] ?>">
                            <div class="card-image-container">
                                <img src="<?= htmlspecialchars($imagePath) ?>" alt="property image" class="card-image">
                                <div class="card-badge"><?= $statusLabel ?></div>
                            </div>
                            <div class="card-content">
                                <div class="card-price"><?= $priceDisplay ?></div>
                                <h3 class="card-title"><?= htmlspecialchars(ucfirst($property['property_type'])) ?> à <?= htmlspecialchars($property['location']) ?></h3>

                                <div class="card-location">
                                    <i data-lucide="map-pin"></i> <?= htmlspecialchars($property['location']) ?>
                                </div>

                                <div class="owner-info">
                                    <i data-lucide="user"></i>
                                    <div>
                                        <strong><?= htmlspecialchars($property['user_nom']) ?></strong>
                                        <span><?= htmlspecialchars($property['user_email']) ?></span>
                                    </div>
                                </div>

                                <div class="card-features">
                                    <div class="feature"><i data-lucide="bed"></i> <?= (int)$property['rooms'] ?> Ch.</div>
                                    <div class="feature"><i data-lucide="bath"></i> <?= (int)$property['bathrooms'] ?> Sdb</div>
                                    <div class="feature"><i data-lucide="maximize"></i> <?= (int)$property['surface'] ?> m²</div>
                                </div>

                                <div class="card-footer">
                                    <a href="../affiche_property/details.php?id=<?= (int)$property['id'] ?>" class="card-btn" title="Voir Détails">
                                        Voir Détails
                                    </a>
    
                                        <a href="../ajout_property/modifier_property.php?id=<?php echo $property['id']; ?>"
                                            class="btn btn-primary " title="Modifier">
                                            <i class="ri-edit-2-fill"></i>
                                        </a>

                                        <a href="#"
                                            class="btn btn-danger" onclick="confirmAction('../affiche_property/delete_property.php?id=<?= (int)$property['id'] ?>', 'Voulez-vous vraiment supprimer cette propriété ?');" title="Supprimer">
                                            <i class="ri-delete-bin-6-fill"></i>
                                        </a>


                                    
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i data-lucide="home"></i>
                    <p>Aucune propriété trouvée.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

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

    <!-- User Info Modal -->
    <div id="user-info-modal" class="custom-modal-overlay">
        <div class="custom-modal user-modal">
            <div class="modal-icon user-modal-icon"><i data-lucide="user"></i></div>
            <h3>Informations Utilisateur</h3>
            <div class="user-details-grid">
                <div class="detail-item">
                    <span class="detail-label">ID</span>
                    <span class="detail-value" id="info-id"></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Nom</span>
                    <span class="detail-value" id="info-nom"></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email</span>
                    <span class="detail-value" id="info-email"></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Rôle</span>
                    <span class="detail-value" id="info-role"></span>
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn-cancel" style="width: 100%;" onclick="closeUserInfo()">Fermer</button>
            </div>
        </div>
    </div>

    <script>
        // Initialisation des icônes Lucide
        lucide.createIcons();

        // Gestion du menu mobile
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
        });

        // Filtrer les propriétés par utilisateur
        function filterProperties(userId) {
            const cards = document.querySelectorAll('.property-card');
            let count = 0;

            cards.forEach(card => {
                if (card.getAttribute('data-user-id') == userId) {
                    card.style.display = 'flex';
                    count++;
                } else {
                    card.style.display = 'none';
                }
            });

            document.getElementById('reset-filter').style.display = 'inline-flex';

            // Scroll to properties section
            document.querySelector('.property-grid').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });

            if (count === 0) {
                alert("Cet utilisateur n'a aucune propriété.");
                resetFilter();
            }
        }

        function resetFilter() {
            const cards = document.querySelectorAll('.property-card');
            cards.forEach(card => {
                card.style.display = 'flex';
            });
            document.getElementById('reset-filter').style.display = 'none';
        }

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
            lucide.createIcons({ root: toast });
            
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

        // --- User Info Modal Logic ---
        function showUserInfo(nom, email, role, id) {
            document.getElementById('info-id').textContent = '#' + id;
            document.getElementById('info-nom').textContent = nom;
            document.getElementById('info-email').textContent = email;
            
            // Styliser le rôle
            const roleSpan = document.getElementById('info-role');
            roleSpan.textContent = role.charAt(0).toUpperCase() + role.slice(1);
            roleSpan.className = 'detail-value badge ' + (role === 'admin' ? 'badge-admin' : 'badge-user');

            document.getElementById('user-info-modal').classList.add('show');
        }

        function closeUserInfo() {
            document.getElementById('user-info-modal').classList.remove('show');
        }

        // Check URL for toast messages
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('toast')) {
            const toastType = urlParams.get('toast');
            if (toastType === 'role_updated') {
                showToast('Le rôle de l\'utilisateur a été mis à jour avec succès.', 'success');
            }
            // Clean URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>

</html>