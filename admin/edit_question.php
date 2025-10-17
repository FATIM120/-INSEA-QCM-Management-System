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
$question_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if question ID is valid
if (empty($question_id)) {
    header("Location: qcm.php");
    exit();
}

// Get question and QCM information
$question = null;
$qcm = null;
$reponses = [];

try {
    // Get question
    $query = "SELECT q.*, qcm.id_qcm, qcm.titre_qcm 
              FROM questions q
              JOIN qcm ON q.id_qcm = qcm.id_qcm
              WHERE q.id_question = :question_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':question_id', $question_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $question = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get answers
        $query = "SELECT * FROM reponses WHERE id_question = :question_id ORDER BY id_reponse";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':question_id', $question_id);
        $stmt->execute();
        
        $reponses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = __('question_not_found');
        header("Location: qcm.php");
        exit();
    }
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize question input
    $texte_question = $database->sanitize($_POST['texte_question']);
    
    // Validate question
    if (empty($texte_question)) {
        $error = __('enter_question_text');
    } elseif (!isset($_POST['reponse']) || count($_POST['reponse']) < 2) {
        $error = __('min_two_answers');
    } elseif (!isset($_POST['correcte']) || empty($_POST['correcte'])) {
        $error = __('at_least_one_correct');
    } else {
        try {
            // Begin transaction
            $db->beginTransaction();
            
            // Update question
            $query = "UPDATE questions SET texte_question = :texte_question WHERE id_question = :question_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':texte_question', $texte_question);
            $stmt->bindParam(':question_id', $question_id);
            $stmt->execute();
            
            // Handle answers
            $reponse_ids = isset($_POST['reponse_id']) ? $_POST['reponse_id'] : [];
            $reponses_texte = $_POST['reponse'];
            $correctes = isset($_POST['correcte']) ? $_POST['correcte'] : [];
            
            // Delete any existing answers not in the form (if some were removed)
            if (!empty($reponse_ids)) {
                $placeholders = implode(',', array_fill(0, count($reponse_ids), '?'));
                $query = "DELETE FROM reponses WHERE id_question = ? AND id_reponse NOT IN ($placeholders)";
                $stmt = $db->prepare($query);
                $stmt->bindValue(1, $question_id);
                
                foreach ($reponse_ids as $index => $id) {
                    $stmt->bindValue($index + 2, $id);
                }
                
                $stmt->execute();
            } else {
                // If no answers were kept, delete all answers
                $query = "DELETE FROM reponses WHERE id_question = :question_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':question_id', $question_id);
                $stmt->execute();
            }
            
            // Update or insert answers
            foreach ($reponses_texte as $index => $reponse_texte) {
                if (!empty($reponse_texte)) {
                    $texte_reponse = $database->sanitize($reponse_texte);
                    $est_correcte = in_array($index, $correctes) ? 1 : 0;
                    
                    if (isset($reponse_ids[$index]) && !empty($reponse_ids[$index])) {
                        // Update existing answer
                        $query = "UPDATE reponses SET 
                                 texte_reponse = :texte_reponse, 
                                 est_correcte = :est_correcte 
                                 WHERE id_reponse = :reponse_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':texte_reponse', $texte_reponse);
                        $stmt->bindParam(':est_correcte', $est_correcte);
                        $stmt->bindParam(':reponse_id', $reponse_ids[$index]);
                        $stmt->execute();
                    } else {
                        // Insert new answer
                        $query = "INSERT INTO reponses (id_question, texte_reponse, est_correcte) 
                                 VALUES (:question_id, :texte_reponse, :est_correcte)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':question_id', $question_id);
                        $stmt->bindParam(':texte_reponse', $texte_reponse);
                        $stmt->bindParam(':est_correcte', $est_correcte);
                        $stmt->execute();
                    }
                }
            }
            
            // Commit transaction
            $db->commit();
            
            $success = __('question_updated');
            
            // Refresh data
            $query = "SELECT * FROM reponses WHERE id_question = :question_id ORDER BY id_reponse";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':question_id', $question_id);
            $stmt->execute();
            $reponses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            // Rollback transaction
            $db->rollBack();
            $error = __('question_update_error') . ": " . $e->getMessage();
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

<?php if (!empty($question)): ?>
<div class="card">
    <h2><?php echo __('qcm'); ?>: <?php echo $question['titre_qcm']; ?></h2>
</div>

<div class="card">
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $question_id; ?>" id="questionForm">
        <div class="form-group">
            <label for="texte_question"><?php echo __('question_text'); ?> *</label>
            <textarea class="form-control" id="texte_question" name="texte_question" rows="3" required><?php echo $question['texte_question']; ?></textarea>
        </div>
        
        <h3><?php echo __('answers'); ?></h3>
        <p><?php echo __('check_correct_answers'); ?></p>
        
        <div id="reponses-container">
            <?php foreach ($reponses as $index => $reponse): ?>
            <div class="form-group" style="display: flex; align-items: center; margin-bottom: 10px;">
                <input type="checkbox" name="correcte[]" value="<?php echo $index; ?>" 
                       <?php echo ($reponse['est_correcte'] == 1) ? 'checked' : ''; ?> 
                       style="margin-right: 10px;">
                <input type="hidden" name="reponse_id[<?php echo $index; ?>]" value="<?php echo $reponse['id_reponse']; ?>">
                <input type="text" class="form-control" name="reponse[<?php echo $index; ?>]" 
                       value="<?php echo $reponse['texte_reponse']; ?>" required>
            </div>
            <?php endforeach; ?>
        </div>
        
        <button type="button" class="btn" id="addReponse" style="margin-bottom: 20px;">+ <?php echo __('add_answer'); ?></button>
        
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-success"><?php echo __('save'); ?></button>
            <a href="edit_qcm.php?id=<?php echo $question['id_qcm']; ?>" class="btn"><?php echo __('back_to_qcm'); ?></a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let reponseCount = <?php echo count($reponses); ?>;
    
    document.getElementById('addReponse').addEventListener('click', function() {
        const container = document.getElementById('reponses-container');
        const newReponse = document.createElement('div');
        newReponse.className = 'form-group';
        newReponse.style.display = 'flex';
        newReponse.style.alignItems = 'center';
        newReponse.style.marginBottom = '10px';
        
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'correcte[]';
        checkbox.value = reponseCount;
        checkbox.style.marginRight = '10px';
        
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control';
        input.name = 'reponse[' + reponseCount + ']';
        input.placeholder = '<?php echo __('new_answer'); ?>';
        input.required = true;
        
        newReponse.appendChild(checkbox);
        newReponse.appendChild(input);
        container.appendChild(newReponse);
        
        reponseCount++;
    });
});
</script>
<?php else: ?>
<div class="card">
    <p><?php echo __('question_not_found_error'); ?></p>
    <a href="qcm.php" class="btn"><?php echo __('back_to_qcm_list'); ?></a>
</div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>