<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Vérifier si l'utilisateur est connecté et est un administrateur
redirectIfNotAuthorized('admin');

// Initialisation de la connexion à la base de données
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Récupération des filières, niveaux et années scolaires
$filieres = [];
$niveaux = [];
$annees = [];

try {
    $stmt = $db->query("SELECT Id_Fil, Lib_Fil FROM filieres ORDER BY Lib_Fil");
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->query("SELECT Id_Niv, Lib_Niv FROM niveaux ORDER BY Id_Niv");
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->query("SELECT id_sc, Lib_sc FROM annee_scolaire ORDER BY id_sc DESC");
    $annees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = $database->sanitize($_POST['nom']);
    $prenom = $database->sanitize($_POST['prenom']);
    $login = $database->sanitize($_POST['login']);
    $password = $database->sanitize($_POST['password']);
    $email = $database->sanitize($_POST['email']);
    $matricule = $database->sanitize($_POST['matricule']);
    $filiere = $database->sanitize($_POST['filiere']);
    $niveau = $database->sanitize($_POST['niveau']);
    $annee = $database->sanitize($_POST['annee']);
    $sexe = $database->sanitize($_POST['sexe']);

    // Vérification de la photo
    $photo = '';
    if (!empty($_FILES['photo']['name'])) {
        $target_dir = "../uploads/";
        $photo = basename($_FILES["photo"]["name"]);
        $target_file = $target_dir . $photo;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Vérifier si le fichier est une image
        $check = getimagesize($_FILES["photo"]["tmp_name"]);
        if ($check === false) {
            $error = __('file_not_image');
        } elseif (!in_array($imageFileType, ["jpg", "png", "jpeg", "gif"])) {
            $error = __('allowed_file_types');
        } elseif (!move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $error = __('upload_error');
        }
    }

    if (empty($error)) {
        try {
            $query = "SELECT ID_etud FROM etudiants WHERE Login_etud = :login OR Email_etud = :email OR Matricule_etud = :matricule";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':login', $login);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':matricule', $matricule);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $error = __('user_exists');
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $query = "INSERT INTO etudiants 
                         (Nom_etud, Prenom, Login_etud, MP_etud, Email_etud, Matricule_etud, id_fil, id_niv, id_as, sex_etud, photo_etud) 
                         VALUES 
                         (:nom, :prenom, :login, :password, :email, :matricule, :filiere, :niveau, :annee, :sexe, :photo)";

                $stmt = $db->prepare($query);
                $stmt->bindParam(':nom', $nom);
                $stmt->bindParam(':prenom', $prenom);
                $stmt->bindParam(':login', $login);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':matricule', $matricule);
                $stmt->bindParam(':filiere', $filiere);
                $stmt->bindParam(':niveau', $niveau);
                $stmt->bindParam(':annee', $annee);
                $stmt->bindParam(':sexe', $sexe);
                $stmt->bindParam(':photo', $photo);

                if ($stmt->execute()) {
                    $success = __('student_added');
                } else {
                    $error = __('student_add_error');
                }
            }
        } catch (PDOException $e) {
            $error = __('db_error') . ": " . $e->getMessage();
        }
    }
}
?>

<h1><?php echo __('add_student'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <form method="post" enctype="multipart/form-data">
        <label for="nom"><?php echo __('last_name'); ?></label>
        <input type="text" class="form-control" id="nom" name="nom" required>

        <label for="prenom"><?php echo __('first_name'); ?></label>
        <input type="text" class="form-control" id="prenom" name="prenom" required>

        <label for="login"><?php echo __('username'); ?></label>
        <input type="text" class="form-control" id="login" name="login" required>

        <label for="password"><?php echo __('password'); ?></label>
        <input type="password" class="form-control" id="password" name="password" required>

        <label for="email"><?php echo __('email'); ?></label>
        <input type="email" class="form-control" id="email" name="email" required>

        <label for="matricule"><?php echo __('student_id'); ?></label>
        <input type="text" class="form-control" id="matricule" name="matricule" required>

        <label for="sexe"><?php echo __('gender'); ?></label>
        <select class="form-control" id="sexe" name="sexe" required>
            <option value="M"><?php echo __('male'); ?></option>
            <option value="F"><?php echo __('female'); ?></option>
        </select>

        <label for="photo"><?php echo __('photo'); ?></label>
        <input type="file" class="form-control" id="photo" name="photo" accept="image/*">

        <label for="filiere"><?php echo __('department'); ?></label>
        <select class="form-control" id="filiere" name="filiere" required>
            <?php foreach ($filieres as $fil): ?>
                <option value="<?php echo $fil['Id_Fil']; ?>"><?php echo $fil['Lib_Fil']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="niveau"><?php echo __('level'); ?></label>
        <select class="form-control" id="niveau" name="niveau" required>
            <?php foreach ($niveaux as $niv): ?>
                <option value="<?php echo $niv['Id_Niv']; ?>"><?php echo $niv['Lib_Niv']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="annee"><?php echo __('school_year'); ?></label>
        <select class="form-control" id="annee" name="annee" required>
            <?php foreach ($annees as $an): ?>
                <option value="<?php echo $an['id_sc']; ?>"><?php echo $an['Lib_sc']; ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-success"><?php echo __('save'); ?></button>
    </form>
</div>

<?php include_once '../includes/footer.php'; ?>