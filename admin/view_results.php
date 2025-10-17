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
$tentative_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$tentative = null;
$results = [];

// Process filter/search if submitted
$search = isset($_GET['search']) ? $database->sanitize($_GET['search']) : '';
$filter_qcm = isset($_GET['qcm']) ? intval($_GET['qcm']) : 0;
$filter_student = isset($_GET['student']) ? intval($_GET['student']) : 0;

// Get all QCMs and students for filter dropdowns
$qcms = [];
$students = [];

try {
    // Get QCMs
    $query = "SELECT id_qcm, titre_qcm FROM qcm ORDER BY titre_qcm";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $qcms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get students
    $query = "SELECT ID_etud, Nom_etud, Prenom FROM etudiants ORDER BY Nom_etud, Prenom";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If a specific tentative is requested
    if (!empty($tentative_id)) {
        // Get tentative information
        $query = "SELECT t.*, q.titre_qcm, e.Nom_etud, e.Prenom 
                  FROM tentatives_qcm t
                  JOIN qcm q ON t.id_qcm = q.id_qcm
                  JOIN etudiants e ON t.id_etud = e.ID_etud
                  WHERE t.id_tentative = :tentative_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':tentative_id', $tentative_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $tentative = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get questions, student answers, and correct answers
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
        } else {
            $error = __('result_not_found');
        }
    } else {
        // List all tentatives with filters
        $all_tentatives = [];
        
        $query = "SELECT t.*, q.titre_qcm, e.Nom_etud, e.Prenom, e.Matricule_etud 
                  FROM tentatives_qcm t
                  JOIN qcm q ON t.id_qcm = q.id_qcm
                  JOIN etudiants e ON t.id_etud = e.ID_etud
                  WHERE 1=1 ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= "AND (e.Nom_etud LIKE :search OR e.Prenom LIKE :search OR e.Matricule_etud LIKE :search OR q.titre_qcm LIKE :search) ";
            $search_param = "%$search%";
            $params[':search'] = $search_param;
        }
        
        if (!empty($filter_qcm)) {
            $query .= "AND t.id_qcm = :qcm_id ";
            $params[':qcm_id'] = $filter_qcm;
        }
        
        if (!empty($filter_student)) {
            $query .= "AND t.id_etud = :student_id ";
            $params[':student_id'] = $filter_student;
        }
        
        $query .= "ORDER BY t.date_tentative DESC";
        
        $stmt = $db->prepare($query);
        
        // Bind parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $all_tentatives = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $error = __('db_error') . ": " . $e->getMessage();
}
?>

<h1><?php echo __('qcm_results'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (empty($tentative_id)): ?>
<div class="card">
    <h2><?php echo __('filters'); ?></h2>
    <form method="get" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="search"><?php echo __('search'); ?></label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="<?php echo __('search_student_placeholder'); ?>" 
                       value="<?php echo $search; ?>">
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="qcm"><?php echo __('qcm'); ?></label>
                <select class="form-control" id="qcm" name="qcm">
                    <option value=""><?php echo __('qcm_list'); ?></option>
                    <?php foreach($qcms as $qcm): ?>
                    <option value="<?php echo $qcm['id_qcm']; ?>" 
                            <?php echo ($filter_qcm == $qcm['id_qcm']) ? 'selected' : ''; ?>>
                        <?php echo $qcm['titre_qcm']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="student"><?php echo __('student'); ?></label>
                <select class="form-control" id="student" name="student">
                    <option value=""><?php echo __('student_list'); ?></option>
                    <?php foreach($students as $student): ?>
                    <option value="<?php echo $student['ID_etud']; ?>" 
                            <?php echo ($filter_student == $student['ID_etud']) ? 'selected' : ''; ?>>
                        <?php echo $student['Nom_etud'] . ' ' . $student['Prenom']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <button type="submit" class="btn"><?php echo __('filter'); ?></button>
        <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="btn"><?php echo __('reset'); ?></a>
    </form>
</div>

<div class="card">
    <h2><?php echo __('qcm_list'); ?></h2>
    
    <?php if (!empty($all_tentatives)): ?>
        <table>
            <tr>
                <th>ID</th>
                <th><?php echo __('student'); ?></th>
                <th><?php echo __('student_id'); ?></th>
                <th><?php echo __('qcm'); ?></th>
                <th><?php echo __('date'); ?></th>
                <th><?php echo __('score'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($all_tentatives as $t): ?>
                <tr>
                    <td><?php echo $t['id_tentative']; ?></td>
                    <td><?php echo $t['Prenom'] . ' ' . $t['Nom_etud']; ?></td>
                    <td><?php echo $t['Matricule_etud']; ?></td>
                    <td><?php echo $t['titre_qcm']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($t['date_tentative'])); ?></td>
                    <td><?php echo round($t['score'], 2); ?>%</td>
                    <td>
                        <a href="view_results.php?id=<?php echo $t['id_tentative']; ?>" class="btn"><?php echo __('details'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><strong><?php echo __('total'); ?>:</strong> <?php echo count($all_tentatives); ?> <?php echo __('qcm_results'); ?></p>
    <?php else: ?>
        <p><?php echo __('no_results_found'); ?></p>
    <?php endif; ?>
</div>
<?php else: ?>
<?php if (!empty($tentative)): ?>
<div class="card">
    <h2><?php echo __('exam_results'); ?></h2>
    <p><strong><?php echo __('qcm'); ?>:</strong> <?php echo $tentative['titre_qcm']; ?></p>
    <p><strong><?php echo __('student'); ?>:</strong> <?php echo $tentative['Prenom'] . ' ' . $tentative['Nom_etud']; ?></p>
    <p><strong><?php echo __('date'); ?>:</strong> <?php echo date('d/m/Y H:i', strtotime($tentative['date_tentative'])); ?></p>
    <p><strong><?php echo __('score'); ?>:</strong> <?php echo round($tentative['score'], 2); ?>%</p>
    
    <h3><?php echo __('review_answers'); ?></h3>
    
    <?php foreach ($results as $index => $result): ?>
        <div class="qcm-container">
            <div class="question">
                <h4><?php echo __('question') ?> <?php echo $index + 1; ?>: <?php echo $result['texte_question']; ?></h4>
                
                <div class="options">
                    <p>
                        <strong><?php echo __('answer'); ?>:</strong> 
                        <?php echo !empty($result['selected_answer_text']) ? $result['selected_answer_text'] : __('no_answer'); ?>
                        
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
    
    <div style="margin-top: 20px;">
        <a href="view_results.php" class="btn"><?php echo __('back_to_results'); ?></a>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>