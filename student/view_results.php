<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Check if user is logged in and is a student
redirectIfNotAuthorized('student');

// Initialize Database connection
$database = new Database();
$db = $database->getConnection();

$student_id = $_SESSION['user_id'];
$tentative_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';
$tentative = null;
$qcm = null;
$results = [];

// Get tentative information
try {
    $query = "SELECT t.*, q.titre_qcm, q.description_qcm, q.duree_minutes 
              FROM tentatives_qcm t
              JOIN qcm q ON t.id_qcm = q.id_qcm
              WHERE t.id_tentative = :tentative_id 
              AND t.id_etud = :student_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tentative_id', $tentative_id);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $tentative = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $query = "SELECT q.id_question, q.texte_question, 
                r.id_reponse as selected_answer_id, r.texte_reponse as selected_answer_text,
                cr.id_reponse as correct_answer_id, cr.texte_reponse as correct_answer_text
                FROM questions q
                LEFT JOIN reponses_etudiants re ON q.id_question = re.id_question AND re.id_tentative = :tentative_id
                LEFT JOIN reponses r ON re.id_reponse = r.id_reponse
                LEFT JOIN reponses cr ON q.id_question = cr.id_question AND cr.est_correcte = 1
                WHERE q.id_qcm = :qcm_id
                ORDER BY q.id_question";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':tentative_id', $tentative_id);
        $stmt->bindParam(':qcm_id', $tentative['id_qcm']);
        $stmt->execute();
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } 
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}

// Get all results if no specific tentative
$all_results = [];
if (empty($tentative_id)) {
    try {
        $query = "SELECT t.*, q.titre_qcm 
                  FROM tentatives_qcm t
                  JOIN qcm q ON t.id_qcm = q.id_qcm
                  WHERE t.id_etud = :student_id
                  ORDER BY t.date_tentative DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        $all_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error = __('db_error') . ": " . $e->getMessage();
    }
}
?>

<h1><?php echo __('qcm_results'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (!empty($tentative)): ?>
    <div class="card">
        <h2><?php echo __('result_for') . ' ' . $tentative['titre_qcm']; ?></h2>
        <p><strong><?php echo __('date'); ?>:</strong> <?php echo date('d/m/Y H:i', strtotime($tentative['date_tentative'])); ?></p>
        <p><strong><?php echo __('score'); ?>:</strong> <?php echo round($tentative['score'], 2); ?>%</p>
        
        <h3><?php echo __('answer_details'); ?></h3>
        
        <?php foreach ($results as $index => $result): ?>
            <div class="qcm-container">
                <div class="question">
                    <h4><?php echo sprintf(__('question_number'), $index + 1) . ': ' . $result['texte_question']; ?></h4>
                    
                    <div class="options">
                        <p>
                            <strong><?php echo __('your_answer'); ?>:</strong> 
                            <?php echo !empty($result['selected_answer_text']) ? $result['selected_answer_text'] : __("no_answer"); ?>
                            
                            <?php if (!empty($result['selected_answer_id']) && $result['selected_answer_id'] == $result['correct_answer_id']): ?>
                                <span style="color: var(--success);">✓ <?php echo __('correct'); ?></span>
                            <?php else: ?>
                                <span style="color: var(--danger);">✗ <?php echo __('incorrect'); ?></span>
                            <?php endif; ?>
                        </p>
                        
                        <p>
                            <strong><?php echo __('correct_answer'); ?>:</strong> 
                            <?php echo $result['correct_answer_text']; ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif (!empty($all_results)): ?>
    <div class="card">
        <h2><?php echo __('all_results'); ?></h2>
        
        <table>
            <tr>
                <th><?php echo __('qcm'); ?></th>
                <th><?php echo __('date'); ?></th>
                <th><?php echo __('score'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($all_results as $result): ?>
                <tr>
                    <td><?php echo $result['titre_qcm']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($result['date_tentative'])); ?></td>
                    <td><?php echo round($result['score'], 2); ?>%</td>
                    <td>
                        <a href="view_results.php?id=<?php echo $result['id_tentative']; ?>" class="btn"><?php echo __('details'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php elseif (empty($error)): ?>
    <div class="card">
        <p><?php echo __('no_results_to_display'); ?></p>
    </div>
<?php endif; ?>

<div style="margin-top: 20px;">
    <a href="dashboard.php" class="btn"><?php echo __('back_to_dashboard'); ?></a>
</div>

<?php include_once '../includes/footer.php'; ?>