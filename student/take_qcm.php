<?php
// Start output buffering to prevent headers already sent error
ob_start();

include_once '../includes/header.php';
include_once '../config/database.php';

// Check if user is logged in and is a student
redirectIfNotAuthorized('student');

// Initialize Database connection
$database = new Database();
$db = $database->getConnection();

$student_id = $_SESSION['user_id'];
$qcm_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';
$qcm = null;
$questions = [];

// Process form submission before any output
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Check if student has already taken this QCM
        $query = "SELECT id_tentative FROM tentatives_qcm 
                  WHERE id_etud = :student_id AND id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = __('already_taken_qcm');
        } else {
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
                          GROUP BY q.id_question";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':qcm_id', $qcm_id);
                $stmt->execute();
                
                $questions_temp = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get answers for each question
                foreach ($questions_temp as $question) {
                    $query = "SELECT * FROM reponses WHERE id_question = :question_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':question_id', $question['id_question']);
                    $stmt->execute();
                    
                    $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $questions[] = [
                        'question' => $question,
                        'answers' => $answers
                    ];
                }
                
                if (!empty($qcm) && !empty($questions)) {
                    // Begin transaction
                    $db->beginTransaction();
                    
                    // Create new tentative
                    $query = "INSERT INTO tentatives_qcm (id_etud, id_qcm, date_tentative) 
                              VALUES (:student_id, :qcm_id, NOW())";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':student_id', $student_id);
                    $stmt->bindParam(':qcm_id', $qcm_id);
                    $stmt->execute();
                    
                    $tentative_id = $db->lastInsertId();
                    
                    // Save student's answers
                    $score = 0;
                    $total_questions = count($questions);
                    
                    foreach ($questions as $q) {
                        $question_id = $q['question']['id_question'];
                        $answer_key = 'question_' . $question_id;
                        
                        if (isset($_POST[$answer_key])) {
                            $selected_answer_id = intval($_POST[$answer_key]);
                            
                            // Save student's answer
                            $query = "INSERT INTO reponses_etudiants (id_tentative, id_question, id_reponse)
                                      VALUES (:tentative_id, :question_id, :answer_id)";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':tentative_id', $tentative_id);
                            $stmt->bindParam(':question_id', $question_id);
                            $stmt->bindParam(':answer_id', $selected_answer_id);
                            $stmt->execute();
                            
                            // Check if answer is correct
                            $query = "SELECT est_correcte FROM reponses 
                                      WHERE id_reponse = :answer_id";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':answer_id', $selected_answer_id);
                            $stmt->execute();
                            
                            $is_correct = $stmt->fetchColumn();
                            
                            if ($is_correct) {
                                $score++;
                            }
                        }
                    }
                    
                    // Calculate final score
                    $final_score = ($total_questions > 0) ? ($score / $total_questions) * 100 : 0;
                    
                    // Update score
                    $query = "UPDATE tentatives_qcm SET score = :score 
                              WHERE id_tentative = :tentative_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':score', $final_score);
                    $stmt->bindParam(':tentative_id', $tentative_id);
                    $stmt->execute();
                    
                    // Commit transaction
                    $db->commit();
                    
                    // Redirect to results page
                    header("Location: view_results.php?id=" . $tentative_id);
                    ob_end_flush();
                    exit();
                }
            } else {
                $error = __('qcm_not_found');
            }
        }
    } catch (PDOException $e) {
        $db->rollBack();
        $error = __('submission_error') . ": " . $e->getMessage();
    }
}

// Check if QCM exists and user has not taken it already (for display)
if (empty($error) && empty($questions)) {
    try {
        // Check if student has already taken this QCM
        $query = "SELECT id_tentative FROM tentatives_qcm 
                  WHERE id_etud = :student_id AND id_qcm = :qcm_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':qcm_id', $qcm_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = __('already_taken_qcm');
        } else {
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
                          GROUP BY q.id_question";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':qcm_id', $qcm_id);
                $stmt->execute();
                
                $questions_temp = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get answers for each question
                foreach ($questions_temp as $question) {
                    $query = "SELECT * FROM reponses WHERE id_question = :question_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':question_id', $question['id_question']);
                    $stmt->execute();
                    
                    $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $questions[] = [
                        'question' => $question,
                        'answers' => $answers
                    ];
                }
            } else {
                $error = __('qcm_not_found');
            }
        }
    } catch (PDOException $e) {
        $error = __('db_error') . ": " . $e->getMessage();
    }
}
?>

<h1><?php echo __('take_qcm'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (!empty($qcm) && !empty($questions)): ?>
    <div class="card">
        <h2><?php echo $qcm['titre_qcm']; ?></h2>
        <p><strong><?php echo __('description'); ?>:</strong> <?php echo $qcm['description_qcm']; ?></p>
        <p><strong><?php echo __('duration_minutes'); ?>:</strong> <?php echo $qcm['duree_minutes']; ?> <?php echo __('minutes'); ?></p>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $qcm_id; ?>">
            <?php foreach ($questions as $index => $q): ?>
                <div class="qcm-container">
                    <div class="question">
                        <h3><?php echo sprintf(__('question_number'), $index + 1) . ': ' . $q['question']['texte_question']; ?></h3>
                        
                        <div class="options">
                            <?php foreach ($q['answers'] as $answer): ?>
                                <label class="option">
                                    <input type="radio" name="question_<?php echo $q['question']['id_question']; ?>" 
                                           value="<?php echo $answer['id_reponse']; ?>" required>
                                    <?php echo $answer['texte_reponse']; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <button type="submit" class="btn btn-success"><?php echo __('submit'); ?></button>
        </form>
    </div>
<?php elseif (empty($error)): ?>
    <div class="card">
        <p><?php echo __('loading_qcm'); ?></p>
    </div>
<?php endif; ?>

<div style="margin-top: 20px;">
    <a href="dashboard.php" class="btn"><?php echo __('back_to_dashboard'); ?></a>
</div>

<?php 
include_once '../includes/footer.php';
// Flush output buffer
ob_end_flush();
?>