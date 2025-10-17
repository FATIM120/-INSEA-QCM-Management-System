<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../student/dashboard.php");
    }
    exit();
}

// Initialize Database connection
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Fetch filières, niveaux, and année scolaire for the form
$filieres = [];
$niveaux = [];
$annees = [];

try {
    // Get filières
    $stmt = $db->query("SELECT Id_Fil, Lib_Fil FROM filieres ORDER BY Lib_Fil");
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get niveaux
    $stmt = $db->query("SELECT Id_Niv, Lib_Niv FROM niveaux ORDER BY Id_Niv");
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get années scolaires
    $stmt = $db->query("SELECT id_sc, Lib_sc FROM annee_scolaire ORDER BY id_sc DESC");
    $annees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Process registration form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize input
    $nom = $database->sanitize($_POST['nom']);
    $prenom = $database->sanitize($_POST['prenom']);
    $login = $database->sanitize($_POST['login']);
    $password = $database->sanitize($_POST['password']);
    $confirm_password = $database->sanitize($_POST['confirm_password']);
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
        
        // Création du dossier uploads s'il n'existe pas
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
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
    
    // Validate input
    if (empty($nom) || empty($prenom) || empty($login) || empty($password) || 
        empty($confirm_password) || empty($email) || empty($matricule) || 
        empty($filiere) || empty($niveau) || empty($annee) || empty($sexe)) {
        
        $error = __('fill_all_fields');
    } elseif ($password !== $confirm_password) {
        $error = __('password_mismatch');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = __('invalid_email');
    } else {
        try {
            // Check if login, email, or matricule already exists
            $query = "SELECT ID_etud FROM etudiants WHERE Login_etud = :login OR Email_etud = :email OR Matricule_etud = :matricule";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':login', $login);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':matricule', $matricule);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = __('user_exists');
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new student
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
                    $success = __('registration_success');
                } else {
                    $error = __('registration_error');
                }
            }
        } catch (PDOException $e) {
            $error = __('db_error') . ": " . $e->getMessage();
        }
    }
}
?>

<div class="login-register-form">
    <h2><?php echo __('add_student'); ?></h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" enctype="multipart/form-data">
        <div class="form-group">
            <label for="nom"><?php echo __('last_name'); ?></label>
            <input type="text" class="form-control" id="nom" name="nom" required>
        </div>
        
        <div class="form-group">
            <label for="prenom"><?php echo __('first_name'); ?></label>
            <input type="text" class="form-control" id="prenom" name="prenom" required>
        </div>
        
        <div class="form-group">
            <label for="login"><?php echo __('username'); ?></label>
            <input type="text" class="form-control" id="login" name="login" required>
        </div>
        
        <div class="form-group">
            <label for="password"><?php echo __('password'); ?></label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password"><?php echo __('confirm_password'); ?></label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
        </div>
        
        <div class="form-group">
            <label for="email"><?php echo __('email'); ?></label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label for="matricule"><?php echo __('student_id'); ?></label>
            <input type="text" class="form-control" id="matricule" name="matricule" required>
        </div>
        
        <div class="form-group">
            <label for="sexe"><?php echo __('gender'); ?></label>
            <select class="form-control" id="sexe" name="sexe" required>
                <option value=""><?php echo __('select'); ?></option>
                <option value="M"><?php echo __('male'); ?></option>
                <option value="F"><?php echo __('female'); ?></option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="photo"><?php echo __('photo'); ?></label>
            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
            <small class="form-text text-muted"><?php echo __('invalid_file_format'); ?></small>
        </div>
        
        <div class="form-group">
            <label for="filiere"><?php echo __('department'); ?></label>
            <select class="form-control" id="filiere" name="filiere" required>
                <option value=""><?php echo __('select_department'); ?></option>
                <?php foreach($filieres as $filiere): ?>
                <option value="<?php echo $filiere['Id_Fil']; ?>"><?php echo $filiere['Lib_Fil']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="niveau"><?php echo __('level'); ?></label>
            <select class="form-control" id="niveau" name="niveau" required>
                <option value=""><?php echo __('select_level'); ?></option>
                <?php foreach($niveaux as $niveau): ?>
                <option value="<?php echo $niveau['Id_Niv']; ?>"><?php echo $niveau['Lib_Niv']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="annee"><?php echo __('school_year'); ?></label>
            <select class="form-control" id="annee" name="annee" required>
                <option value=""><?php echo __('select_year'); ?></option>
                <?php foreach($annees as $annee): ?>
                <option value="<?php echo $annee['id_sc']; ?>"><?php echo $annee['Lib_sc']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button type="submit" class="btn btn-success"><?php echo __('register'); ?></button>
    </form>
    
    <div style="margin-top: 20px; text-align: center;">
        <p><?php echo __('already_have_account'); ?> <a href="login.php"><?php echo __('login'); ?></a></p>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>