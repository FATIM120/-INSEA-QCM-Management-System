<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Check if user is logged in and is an admin
redirectIfNotAuthorized('admin');

// Initialize Database connection
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if student ID is valid
if (empty($student_id)) {
    header("Location: students.php");
    exit();
}

// Fetch filières, niveaux, and année scolaire for the form
$filieres = [];
$niveaux = [];
$annees = [];
$student = null;

try {
    // Get filières, niveaux et années scolaires
    $queries = [
        "SELECT Id_Fil AS id, Lib_Fil AS libelle, 'filiere' AS type FROM filieres ORDER BY Lib_Fil",
        "SELECT Id_Niv AS id, Lib_Niv AS libelle, 'niveau' AS type FROM niveaux ORDER BY Id_Niv",
        "SELECT id_sc AS id, Lib_sc AS libelle, 'annee' AS type FROM annee_scolaire ORDER BY id_sc DESC"
    ];
    
    foreach ($queries as $query) {
        $stmt = $db->prepare($query);
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['type'] == 'filiere') {
                $filieres[] = $row;
            } elseif ($row['type'] == 'niveau') {
                $niveaux[] = $row;
            } else {
                $annees[] = $row;
            }
        }
    }
    
    // Get student information
    $query = "SELECT * FROM etudiants WHERE ID_etud = :student_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = __('student_not_found');
    }
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($student)) {
    // Sanitize and trim input
    function sanitizeInput($input) {
        return trim(htmlspecialchars($input));
    }
    
    $nom = sanitizeInput($_POST['nom']);
    $prenom = sanitizeInput($_POST['prenom']);
    $login = sanitizeInput($_POST['login']);
    $password = sanitizeInput($_POST['password']); // Optional for update
    $email = sanitizeInput($_POST['email']);
    $matricule = sanitizeInput($_POST['matricule']);
    $filiere = sanitizeInput($_POST['filiere']);
    $niveau = sanitizeInput($_POST['niveau']);
    $annee = sanitizeInput($_POST['annee']);
    $sex = sanitizeInput($_POST['sex']);
    
    // Validate input
    if (empty($nom) || empty($prenom) || empty($login) || 
        empty($email) || empty($matricule) || empty($filiere) || empty($niveau) || empty($annee) || empty($sex)) {
        
        $error = __('fill_all_fields');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = __('invalid_email');
    } else {
        try {
            // Check if login, email, or matricule exists for other students
            $query = "SELECT ID_etud FROM etudiants 
                     WHERE (Login_etud = :login OR Email_etud = :email OR Matricule_etud = :matricule) 
                     AND ID_etud != :student_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':login', $login);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':matricule', $matricule);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = __('user_exists');
            } else {
                // Handle file upload
                if (!empty($_FILES['photo']['name'])) {
                    $targetDir = "../uploads/";
                    $photoName = basename($_FILES['photo']['name']);
                    $targetFile = $targetDir . $photoName;
                    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
                    $allowedFormats = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (!in_array($imageFileType, $allowedFormats)) {
                        $error = __('invalid_file_format');
                    } elseif (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
                        $photo = $targetFile;
                    } else {
                        $error = __('upload_error');
                    }
                } else {
                    $photo = $student['photo_etud'];
                }
                
                // Update student information
                $query = "UPDATE etudiants SET 
                         Nom_etud = :nom, 
                         Prenom = :prenom, 
                         Login_etud = :login, 
                         Email_etud = :email, 
                         Matricule_etud = :matricule, 
                         id_fil = :filiere, 
                         id_niv = :niveau, 
                         id_as = :annee, 
                         sex_etud = :sex, 
                         photo_etud = :photo" .
                         (!empty($password) ? ", MP_etud = :password" : "") .
                         " WHERE ID_etud = :student_id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':nom', $nom);
                $stmt->bindParam(':prenom', $prenom);
                $stmt->bindParam(':login', $login);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':matricule', $matricule);
                $stmt->bindParam(':filiere', $filiere);
                $stmt->bindParam(':niveau', $niveau);
                $stmt->bindParam(':annee', $annee);
                $stmt->bindParam(':sex', $sex);
                $stmt->bindParam(':photo', $photo);
                $stmt->bindParam(':student_id', $student_id);
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt->bindParam(':password', $hashed_password);
                }
                
                if ($stmt->execute()) {
                    $success = __('student_updated');
                } else {
                    $error = __('update_error');
                }
            }
        } catch (PDOException $e) {
            $error = __('db_error') . ": " . $e->getMessage();
        }
    }
}
?>

<h1><?php echo __('edit_student'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (!empty($student)): ?>
<div class="card">
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $student_id; ?>" enctype="multipart/form-data">
        <div class="form-group">
            <label><?php echo __('profile_photo'); ?>: </label>
            <?php if (!empty($student['photo_etud'])) : ?>
                <br><img src="../uploads/<?= $student['photo_etud'] ?>" width="100" alt="<?php echo __('student_photo'); ?>">
            <?php else : ?>
                <p><?php echo __('no_photo'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
           
            <input type="file" name="photo">
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="nom"><?php echo __('last_name'); ?></label>
                <input type="text" class="form-control" id="nom" name="nom" required 
                       value="<?php echo $student['Nom_etud']; ?>">
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="prenom"><?php echo __('first_name'); ?></label>
                <input type="text" class="form-control" id="prenom" name="prenom" required 
                       value="<?php echo $student['Prenom']; ?>">
            </div>
        </div>
        
        <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="login"><?php echo __('username'); ?></label>
                <input type="text" class="form-control" id="login" name="login" required 
                       value="<?php echo $student['Login_etud']; ?>">
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="password"><?php echo __('leave_empty_password'); ?></label>
                <input type="password" class="form-control" id="password" name="password">
            </div>
        </div>
        
        <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="email"><?php echo __('email'); ?></label>
                <input type="email" class="form-control" id="email" name="email" required 
                       value="<?php echo $student['Email_etud']; ?>">
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="matricule"><?php echo __('student_id'); ?></label>
                <input type="text" class="form-control" id="matricule" name="matricule" required 
                       value="<?php echo $student['Matricule_etud']; ?>">
            </div>
        </div>
        
        <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="filiere"><?php echo __('department'); ?></label>
                <select class="form-control" id="filiere" name="filiere" required>
                    <option value=""><?php echo __('select_department'); ?></option>
                    <?php foreach($filieres as $filiere): ?>
                    <option value="<?php echo $filiere['id']; ?>" 
                            <?php echo ($student['id_fil'] == $filiere['id']) ? 'selected' : ''; ?>>
                        <?php echo $filiere['libelle']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="niveau"><?php echo __('level'); ?></label>
                <select class="form-control" id="niveau" name="niveau" required>
                    <option value=""><?php echo __('select_level'); ?></option>
                    <?php foreach($niveaux as $niveau): ?>
                    <option value="<?php echo $niveau['id']; ?>" 
                            <?php echo ($student['id_niv'] == $niveau['id']) ? 'selected' : ''; ?>>
                        <?php echo $niveau['libelle']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="annee"><?php echo __('school_year'); ?></label>
                <select class="form-control" id="annee" name="annee" required>
                    <option value=""><?php echo __('select_year'); ?></option>
                    <?php foreach($annees as $annee): ?>
                    <option value="<?php echo $annee['id']; ?>" 
                            <?php echo ($student['id_as'] == $annee['id']) ? 'selected' : ''; ?>>
                        <?php echo $annee['libelle']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label><?php echo __('gender'); ?>:</label>
                <select name="sex" required>
                    <option value="M" <?= ($student['sex_etud'] == 'M') ? 'selected' : '' ?>><?php echo __('male'); ?></option>
                    <option value="F" <?= ($student['sex_etud'] == 'F') ? 'selected' : '' ?>><?php echo __('female'); ?></option>
                </select>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-success"><?php echo __('save_changes'); ?></button>
            <a href="students.php" class="btn"><?php echo __('cancel'); ?></a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <p><?php echo __('student_not_found_error'); ?></p>
    <a href="students.php" class="btn"><?php echo __('back_to_student_list'); ?></a>
</div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>