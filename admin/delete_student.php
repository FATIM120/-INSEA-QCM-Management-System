<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Vérifier si l'utilisateur est connecté et est admin
redirectIfNotAuthorized('admin');

// Initialisation de la connexion à la base de données
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Vérifier si l'ID de l'étudiant est valide
if (empty($student_id)) {
    header("Location: students.php");
    exit();
}

// Récupérer les informations de l'étudiant avant la suppression
$student_name = '';
try {
    $query = "SELECT Nom_etud, Prenom FROM etudiants WHERE ID_etud = :student_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $student_name = $row['Prenom'] . ' ' . $row['Nom_etud'];
    } else {
        $error = __('student_not_found');
        header("Location: students.php");
        exit();
    }
} catch (PDOException $e) {
    $error = __('database_error') . ": " . $e->getMessage();
}

// Traitement de la suppression si confirmée
if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
    try {
        $db->beginTransaction();
        
        // Récupérer les IDs de tentatives
        $query = "SELECT id_tentative FROM tentatives_qcm WHERE id_etud = :student_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        $tentative_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($tentative_ids)) {
            // Supprimer les réponses associées
            $placeholders = implode(',', array_fill(0, count($tentative_ids), '?'));
            $query = "DELETE FROM reponses_etudiants WHERE id_tentative IN ($placeholders)";
            $stmt = $db->prepare($query);
            
            foreach ($tentative_ids as $index => $id) {
                $stmt->bindValue($index + 1, $id);
            }
            
            $stmt->execute();
            
            // Supprimer les tentatives
            $query = "DELETE FROM tentatives_qcm WHERE id_etud = :student_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
        }
        
        // Supprimer l'étudiant
        $query = "DELETE FROM etudiants WHERE ID_etud = :student_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        
        if ($stmt->execute()) {
            $db->commit();
            $success = sprintf(__('student_deleted_success'), $student_name);
        } else {
            $db->rollBack();
            $error = __('student_deletion_error');
        }
    } catch (PDOException $e) {
        $db->rollBack();
        $error = __('database_error') . ": " . $e->getMessage();
    }
}
?>

<h1><?php echo __('delete_student'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <div style="margin-top: 20px;">
        <a href="students.php" class="btn"><?php echo __('back_to_student_list'); ?></a>
    </div>
<?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <div style="margin-top: 20px;">
        <a href="students.php" class="btn"><?php echo __('back_to_student_list'); ?></a>
    </div>
<?php else: ?>
    <div class="card">
        <h2><?php echo __('delete_confirmation'); ?></h2>
        <p><?php echo sprintf(__('confirm_delete_student'), "<strong>$student_name</strong>"); ?></p>
        <p class="alert alert-warning"><?php echo __('delete_student_warning'); ?></p>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $student_id; ?>">
            <input type="hidden" name="confirm_delete" value="yes">
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-danger"><?php echo __('confirm_deletion'); ?></button>
                <a href="students.php" class="btn"><?php echo __('cancel'); ?></a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>