<?php
require_once '../config.php';
//ouverture d'une connexion à la base de données. 
$pdo = getConnection();

$action = $_GET['action'] ?? 'list';
$user = null;
$row = null;
$error = null;

switch ($action) {

    case 'list':
        //récupérer la liste des utilisateurs 
        try {
            $sql = "SELECT * FROM users";
            $stmt = $pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action  " . $e->getMessage();
        }
        break;
    case 'save':
        //sauvegarder la création d'un utilisateur 
        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
            return;
        }
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];

        if (empty($role) || empty($email) || empty($password)) {
            $error = "Tous les chanmps sont obligatoires";
            return;
        }
        try {
            $sql = "INSERT INTO users (email, password, role) VALUES (:email,:password,:role)";
            $stmt = $pdo->prepare($sql);
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bindParam("email", $email, PDO::PARAM_STR);
            $stmt->bindParam("password", $hashedPassword, PDO::PARAM_STR);
            $stmt->bindParam("role", $role, PDO::PARAM_STR);
            $stmt->execute();
            header("location:index.php?action=list");
            exit;
        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action  " . $e->getMessage();
        }
        break;


    case 'update':
        //sauvegarder la modification d'un utilisateur
        try {

            if (empty($role) || empty($email) || empty($password)) {
                $error = "Tous les chanmps sont obligatoires";
                return;
            }

            if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
                $id = $_POST['idToUpdate'];
                $password = isset($_POST['password']) ? $_POST['password'] : '';
                $email = isset($_POST['email']) ? $_POST['email'] : '';
                $role = isset($_POST['role']) ? $_POST['role'] : '';
                $sql = "UPDATE users SET  email = ?, password = ?, role = ? WHERE id = ?";
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$email, $hashedPassword, $role, $id]);
                header('Location: index.php?action=list');
                exit;
            }
        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action   " . $e->getMessage();
        }

        break;
    case 'view':
        // Récupérer un utilisateur pour affichage
        try {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch();

                if (!$user) {
                    header('location: index.php?action=list');
                    exit;
                }
            }

        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action  " . $e->getMessage();
        }
        break;
    case 'edit':
        // Récupérer un utilisateur pour edition 
        try {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch();

                if (!$user) {
                    header('location: index.php?action=list');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action  " . $e->getMessage();
        }
        break;
    case 'delete':
        //supprimer un utilisateur 
        try {
            $id = $_GET['id'];
            $sql = "DELETE FROM users WHERE id=:id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam("id", $id, PDO::PARAM_INT);
            $stmt->execute();
            header('location: index.php?action=list');
        } catch (PDOException $e) {
            $error = "une Erreur s'est produite dans $action " . $e->getMessage();
        }
        break;
    default:
        break;
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TP CRUD PHP/MySQL - Étape 1</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Document</title>
</head>

<body>

    <script type="text/javascript">
        function validation(evt) {
            evt.preventDefault();
            if (!confirm("Est-vous certain de vouloir supprimer l'utilisateur ?")) {
                return;
            }
            location.href = evt.target.href;
        }
    </script>



    <!-- list -->
    <div class="container mt-5">

        <?php
        switch ($action):
            case 'list':
                // ===========================//
                // VUE affichage de la liste.//
                // =========================//
                ?>




                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <a href="index.php?action=create" class="btn btn-primary mb-3 text-white bold">
                    <i class="bi bi-plus-circle"></i> <b>Ajouter un utilisateur</b>
                </a>
                <hr>
                <h5> Liste des Utilisateurs </h5>

                <table class="table  table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th> ID </th>
                            <th> EMAIL </th>
                            <th>PASSWORD </th>
                            <th>ROLE </th>
                            <th> CREATED AT</th>
                            <th> UPDATED AT </th>
                            <th> </th>
                            <th> </th>
                            <th> </th>
                        </tr>
                    </thead>


                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td> <?= $row['id'] ?></td>
                            <td> <?= $row['email'] ?></td>
                            <td> <?= $row['password'] ?></td>
                            <td> <?= $row['role'] ?></td>
                            <td> <?= $row['created_at'] ?></td>
                            <td> <?= $row['updated_at'] ?></td>
                            <td> <a href="index.php?id=<?= $row['id'] ?>&action=edit" class="btn btn-light">✏️ </a>
                            </td>
                            <td> <a href="index.php?id=<?= $row['id'] ?> &action=delete" class="btn btn-light"
                                    onclick="validation(event)">🗑️</a>
                            </td>
                            <td> <a href="index.php?id=<?= $row['id'] ?> &action=view" class="btn btn-light">👁️ </a> </td>


                        </tr>

                    <?php endforeach ?>
                </table>
                <?php
                break;

            case "create":
                // ================================//
                // VUE création d'un utilisateur  //
                // ==============================//
                ?>
                <h5> Ajouter un utilisateur</h5>
                <hr>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form action="index.php?action=save" method="post">
                    <div class="mb-3 p-3 m-3 w-50">

                        <input type="text" placeholder="email" class="form-control mb-2" name="email" value="">
                        <input type="password" class="form-control mb-2" placeholder="password" name="password" value="">
                        <select name="role" id="role" class="form-control mb-2" value="">
                            <option selected> selectionner un élément </option>
                            <option value="guest"> Guest </option>
                            <option value="author"> Author </option>
                            <option value="editor"> Editor </option>
                            <option value="admin"> Admin </option>
                        </select>
                        <button class="btn btn-primary mb-3 d-block w-50"> <b>Enregistrer 💾 </b></button>
                    </div>
                </form>

                <?php
                break;
            case 'view':
                // =================================//
                // VUE affichage d'un utilisateur. //
                // ================================//
                if ($user):

                    ?>

                    <h5>Détails de l'utilisateur</h5>
                    <hr>
                    <div class="card">
                        <div class="card-header bg-black text-white">
                            <h6 class="mb-0 ">Informations personnelles</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-3"><strong>ID :</strong></div>
                                <div class="col-md-9"><?= $user['id'] ?></div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-3"><strong>Email :</strong></div>
                                <div class="col-md-9"><?= htmlspecialchars($user['email']) ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-3"><strong>Rôle :</strong></div>
                                <div class="col-md-9">
                                    <span
                                        class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'guest' ? 'warning' : 'secondary') ?>">
                                        <?= htmlspecialchars($user['role']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-3"><strong>Date de création :</strong></div>
                                <div class="col-md-9"><?= date('d/m/Y à H:i', strtotime($user['created_at'])) ?></div>
                            </div>
                            <?php if ($user['updated_at']): ?>
                                <div class="row mb-3">
                                    <div class="col-md-3"><strong>Dernière modification :</strong></div>
                                    <div class="col-md-9"><?= date('d/m/Y à H:i', strtotime($user['updated_at'])) ?></div>
                                </div>


                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mt-3">

                        <a href="index.php?action=list" class="btn btn-primary">
                            <i class="bi bi-arrow-left"></i> <b>Retour à la liste</b>
                        </a>
                    </div>

                    <?php
                endif;
                break;

            case "edit":
                // ==============================//
                // VUE édition d'un utilisateur //
                // =============================//
                if ($user):
                    ?>
                    <h5> Edition d'un Utilisateur </h5>
                    <hr>
                    <form action="index.php?action=update" method="post">
                        <div class="mb-3 p-3 m-3 w-50">
                            <input name="idToUpdate" type="hidden" value="<?= $user['id'] ?>">
                            <input type="text" placeholder="email" class="form-control mb-1" name="email"
                                value="<?= $user['email'] ?>">
                            <input type="password" class="form-control mb-1" placeholder="password" name="password"
                                value="<?= $user['password'] ?>">
                            <select name="role" id="role" class="form-control m-1" value="<?= $user['role'] ?>">
                                <option selected> selectionner un élément </option>
                                <option <?= $user['role'] == 'guest' ? 'selected' : '' ?> value="guest"> Guest </option>
                                <option <?= $user['role'] == 'author' ? 'selected' : '' ?> value="author"> Author </option>
                                <option <?= $user['role'] == 'editor' ? 'selected' : '' ?> value="editor"> Editor </option>
                                <option <?= $user['role'] == 'admin' ? 'selected' : '' ?> value="admin"> Admin </option>
                            </select>

                            <button class="btn btn-primary mb-3 d-block w-50"><b> Enregistrer 💾 </b></button>
                            <a href="index.php?action=list" class="btn btn-primary">
                                <b>Retour à la liste</b>
                            </a>
                        </div>
                    </form>

                    <?php
                endif;
                break;

            default:
                break;

        endswitch ?>
    </div>

</body>

</html>