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
$qcm_id = isset($_GET['qcm_id']) ? intval($_GET['qcm_id']) : 0;

// Check if QCM ID is valid
if (empty($qcm_id)) {
    header("Location: qcm.php");
    exit();
}

// Get QCM information
$qcm = null;
try {
    $query = "SELECT * FROM qcm WHERE id_qcm = :qcm_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':qcm_id', $qcm_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $qcm = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = __('qcm_not_found');
        header("Location: qcm.php");
        exit();
    }
} catch (PDOException $e) {
    $error = __('database_error') . ": " . $e->getMessage();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize question input
    $texte_question = $database->sanitize($_POST['texte_question']);
    
    // Validate question
    if (empty($texte_question)) {
        $error = __('enter_question_text');
    } elseif (!isset($_POST['reponse']) || count($_POST['reponse']) < 2) {
        $error = __('enter_at_least_two_answers');
    } elseif (!isset($_POST['correcte']) || empty($_POST['correcte'])) {
        $error = __('indicate_correct_answer');
    } else {
        try {
            // Begin transaction
            $db->beginTransaction();
            
            // Insert question
            $query = "INSERT INTO questions (id_qcm, texte_question) VALUES (:qcm_id, :texte_question)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':qcm_id', $qcm_id);
            $stmt->bindParam(':texte_question', $texte_question);
            $stmt->execute();
            
            $question_id = $db->lastInsertId();
            
            // Insert answers
            $reponses = $_POST['reponse'];
            $correctes = isset($_POST['correcte']) ? $_POST['correcte'] : [];
            
            foreach ($reponses as $index => $reponse) {
                if (!empty($reponse)) {
                    $texte_reponse = $database->sanitize($reponse);
                    $est_correcte = in_array($index, $correctes) ? 1 : 0;
                    
                    $query = "INSERT INTO reponses (id_question, texte_reponse, est_correcte) 
                             VALUES (:question_id, :texte_reponse, :est_correcte)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':question_id', $question_id);
                    $stmt->bindParam(':texte_reponse', $texte_reponse);
                    $stmt->bindParam(':est_correcte', $est_correcte);
                    $stmt->execute();
                }
            }
            
            // Commit transaction
            $db->commit();
            
            $success = __('question_added_success');
            
            // Clear form data after successful submission
            $texte_question = '';
        } catch (PDOException $e) {
            // Rollback transaction
            $db->rollBack();
            $error = __('question_add_error') . ": " . $e->getMessage();
        }
    }
}
?>

<h1><?php echo __('add_question_to_qcm'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <h2><?php echo __('qcm'); ?>: <?php echo $qcm['titre_qcm']; ?></h2>
    <p><?php echo $qcm['description_qcm']; ?></p>
</div>

<div class="card">
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?qcm_id=' . $qcm_id; ?>" id="questionForm">
        <div class="form-group">
            <label for="texte_question"><?php echo __('question_text'); ?> *</label>
            <textarea class="form-control" id="texte_question" name="texte_question" rows="3" required><?php echo isset($texte_question) ? $texte_question : ''; ?></textarea>
        </div>
        
        <h3><?php echo __('answers'); ?></h3>
        <p><?php echo __('check_correct_answers'); ?></p>
        
        <div id="reponses-container">
            <div class="form-group" style="display: flex; align-items: center; margin-bottom: 10px;">
                <input type="checkbox" name="correcte[]" value="0" style="margin-right: 10px;">
                <input type="text" class="form-control" name="reponse[]" placeholder="<?php echo __('answer'); ?> 1" required>
            </div>
            
            <div class="form-group" style="display: flex; align-items: center; margin-bottom: 10px;">
                <input type="checkbox" name="correcte[]" value="1" style="margin-right: 10px;">
                <input type="text" class="form-control" name="reponse[]" placeholder="<?php echo __('answer'); ?> 2" required>
            </div>
        </div>
        
        <button type="button" class="btn" id="addReponse" style="margin-bottom: 20px;"><?php echo __('add_answer'); ?></button>
        
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-success"><?php echo __('save'); ?></button>
            <a href="edit_qcm.php?id=<?php echo $qcm_id; ?>" class="btn"><?php echo __('back_to_qcm'); ?></a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let reponseCount = 2;
    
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
        input.name = 'reponse[]';
        input.placeholder = '<?php echo __('answer'); ?> ' + (reponseCount + 1);
        input.required = true;
        
        newReponse.appendChild(checkbox);
        newReponse.appendChild(input);
        container.appendChild(newReponse);
        
        reponseCount++;
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>