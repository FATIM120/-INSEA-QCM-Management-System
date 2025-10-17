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

// Fetch filières and niveaux for the form
$filieres = [];
$niveaux = [];
$qcm = null;
$questions = [];

try {
    // Get filières
    $query = "SELECT Id_Fil, Lib_Fil FROM filieres ORDER BY Lib_Fil";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get niveaux
    $query = "SELECT Id_Niv, Lib_Niv FROM niveaux ORDER BY Id_Niv";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get QCM information
    $query = "SELECT * FROM qcm WHERE id_qcm = :qcm_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':qcm_id', $qcm_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $qcm = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get QCM questions
        $query = "SELECT q.*, COUNT(r.id_reponse) as nb_reponses 
                  FROM questions q
                  LEFT JOIN reponses r ON q.id_question = r.id_question
                  WHERE q.id_qcm = :qcm_id
                  GROUP BY q.id_question
                  ORDER BY q.id_question";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = __('qcm_not_found');
    }
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($qcm)) {
    // Sanitize input
    $titre = $database->sanitize($_POST['titre']);
    $description = $database->sanitize($_POST['description']);
    $duree = intval($_POST['duree']);
    $filiere = isset($_POST['filiere']) && !empty($_POST['filiere']) ? intval($_POST['filiere']) : null;
    $niveau = isset($_POST['niveau']) && !empty($_POST['niveau']) ? intval($_POST['niveau']) : null;
    
    // Validate input
    if (empty($titre) || empty($description) || $duree <= 0) {
        $error = __('fill_required_fields');
    } else {
        try {
            // Update QCM
            $query = "UPDATE qcm SET 
                     titre_qcm = :titre, 
                     description_qcm = :description, 
                     duree_minutes = :duree, 
                     id_fil = :filiere, 
                     id_niv = :niveau 
                     WHERE id_qcm = :qcm_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':titre', $titre);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':duree', $duree);
            $stmt->bindParam(':filiere', $filiere);
            $stmt->bindParam(':niveau', $niveau);
            $stmt->bindParam(':qcm_id', $qcm_id);
            
            if ($stmt->execute()) {
                $success = __('qcm_updated');
                
                // Refresh QCM data
                $query = "SELECT * FROM qcm WHERE id_qcm = :qcm_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':qcm_id', $qcm_id);
                $stmt->execute();
                $qcm = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = __('qcm_update_error');
            }
        } catch (PDOException $e) {
            $error = __('db_error') . ": " . $e->getMessage();
        }
    }
}
?>

<h1><?php echo __('edit_qcm'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (!empty($qcm)): ?>
<div class="card">
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $qcm_id; ?>">
        <div class="form-group">
            <label for="titre"><?php echo __('qcm_title'); ?> *</label>
            <input type="text" class="form-control" id="titre" name="titre" required 
                   value="<?php echo $qcm['titre_qcm']; ?>">
        </div>
        
        <div class="form-group">
            <label for="description"><?php echo __('description'); ?> *</label>
            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo $qcm['description_qcm']; ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="duree"><?php echo __('duration_minutes'); ?> *</label>
            <input type="number" class="form-control" id="duree" name="duree" required min="1" 
                   value="<?php echo $qcm['duree_minutes']; ?>">
        </div>
        
        <div style="display: flex; flex-wrap: wrap; gap: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="filiere"><?php echo __('department'); ?> (<?php echo __('optional'); ?>)</label>
                <select class="form-control" id="filiere" name="filiere">
                    <option value=""><?php echo __('all'); ?></option>
                    <?php foreach($filieres as $filiere): ?>
                    <option value="<?php echo $filiere['Id_Fil']; ?>" 
                            <?php echo ($qcm['id_fil'] == $filiere['Id_Fil']) ? 'selected' : ''; ?>>
                        <?php echo $filiere['Lib_Fil']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="niveau"><?php echo __('level'); ?> (<?php echo __('optional'); ?>)</label>
                <select class="form-control" id="niveau" name="niveau">
                    <option value=""><?php echo __('all'); ?></option>
                    <?php foreach($niveaux as $niveau): ?>
                    <option value="<?php echo $niveau['Id_Niv']; ?>" 
                            <?php echo ($qcm['id_niv'] == $niveau['Id_Niv']) ? 'selected' : ''; ?>>
                        <?php echo $niveau['Lib_Niv']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-success"><?php echo __('save_changes'); ?></button>
            <a href="qcm.php" class="btn"><?php echo __('cancel'); ?></a>
        </div>
    </form>
</div>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h2><?php echo __('questions_count', ['count' => count($questions)]); ?></h2>
        <a href="add_question.php?qcm_id=<?php echo $qcm_id; ?>" class="btn btn-success"><?php echo __('add_question'); ?></a>
    </div>
    
    <?php if (!empty($questions)): ?>
        <table>
            <tr>
                <th><?php echo __('id'); ?></th>
                <th><?php echo __('question'); ?></th>
                <th><?php echo __('answers_count'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($questions as $question): ?>
                <tr>
                    <td><?php echo $question['id_question']; ?></td>
                    <td><?php echo $question['texte_question']; ?></td>
                    <td><?php echo $question['nb_reponses']; ?></td>
                    <td>
                        <a href="edit_question.php?id=<?php echo $question['id_question']; ?>" class="btn btn-warning"><?php echo __('edit'); ?></a>
                        <a href="delete_question.php?id=<?php echo $question['id_question']; ?>&qcm_id=<?php echo $qcm_id; ?>" class="btn btn-danger" 
                           onclick="return confirm('<?php echo __('confirm_delete_question'); ?>');"><?php echo __('delete'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p><?php echo __('no_questions'); ?></p>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="card">
    <p><?php echo __('qcm_not_found_error'); ?></p>
    <a href="qcm.php" class="btn"><?php echo __('back_to_qcm_list'); ?></a>
</div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>