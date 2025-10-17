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
$qcm_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if QCM ID is valid
if (empty($qcm_id)) {
    header("Location: qcm.php");
    exit();
}

// Get QCM information before deletion
$qcm_title = '';
try {
    $query = "SELECT titre_qcm FROM qcm WHERE id_qcm = :qcm_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':qcm_id', $qcm_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $qcm_title = $row['titre_qcm'];
    } else {
        $error = "QCM non trouvé.";
        header("Location: qcm.php");
        exit();
    }
} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
}

// Process deletion if confirmed
if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
    try {
        // Begin transaction
        $db->beginTransaction();
        
        // First, check if there are tentatives for this QCM
        $query = "SELECT COUNT(*) FROM tentatives_qcm WHERE id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        $tentatives_count = $stmt->fetchColumn();
        
        // If there are tentatives, delete them and their responses first
        if ($tentatives_count > 0) {
            // Get all tentative IDs for this QCM
            $query = "SELECT id_tentative FROM tentatives_qcm WHERE id_qcm = :qcm_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':qcm_id', $qcm_id);
            $stmt->execute();
            
            $tentative_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($tentative_ids)) {
                // Delete from reponses_etudiants for these tentatives
                $placeholders = implode(',', array_fill(0, count($tentative_ids), '?'));
                $query = "DELETE FROM reponses_etudiants WHERE id_tentative IN ($placeholders)";
                $stmt = $db->prepare($query);
                
                foreach ($tentative_ids as $index => $id) {
                    $stmt->bindValue($index + 1, $id);
                }
                
                $stmt->execute();
            }
            
            // Delete tentatives
            $query = "DELETE FROM tentatives_qcm WHERE id_qcm = :qcm_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':qcm_id', $qcm_id);
            $stmt->execute();
        }
        
        // Get all question IDs for this QCM
        $query = "SELECT id_question FROM questions WHERE id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        
        $question_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Delete answers for each question
        if (!empty($question_ids)) {
            $placeholders = implode(',', array_fill(0, count($question_ids), '?'));
            $query = "DELETE FROM reponses WHERE id_question IN ($placeholders)";
            $stmt = $db->prepare($query);
            
            foreach ($question_ids as $index => $id) {
                $stmt->bindValue($index + 1, $id);
            }
            
            $stmt->execute();
        }
        
        // Delete questions
        $query = "DELETE FROM questions WHERE id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        
        // Finally, delete the QCM
        $query = "DELETE FROM qcm WHERE id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':qcm_id', $qcm_id);
        
        if ($stmt->execute()) {
            // Commit transaction
            $db->commit();
            $success = "Le QCM \"$qcm_title\" a été supprimé avec succès.";
        } else {
            // Rollback transaction
            $db->rollBack();
            $error = "Erreur lors de la suppression du QCM.";
        }
    } catch (PDOException $e) {
        // Rollback transaction
        $db->rollBack();
        $error = "Erreur de base de données: " . $e->getMessage();
    }
}
?>

<h1>Supprimer un QCM</h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <div style="margin-top: 20px;">
        <a href="qcm.php" class="btn">Retour à la liste des QCMs</a>
    </div>
<?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <div style="margin-top: 20px;">
        <a href="qcm.php" class="btn">Retour à la liste des QCMs</a>
    </div>
<?php else: ?>
    <div class="card">
        <h2>Confirmation de suppression</h2>
        <p>Êtes-vous sûr de vouloir supprimer le QCM <strong>"<?php echo $qcm_title; ?>"</strong> ?</p>
        <p class="alert alert-warning">Attention: Cette action est irréversible. Toutes les questions, réponses et résultats des étudiants associés à ce QCM seront également supprimés.</p>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $qcm_id; ?>">
            <input type="hidden" name="confirm_delete" value="yes">
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                <a href="qcm.php" class="btn">Annuler</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>
