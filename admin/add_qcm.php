<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Vérifier si l'utilisateur est connecté et est admin
redirectIfNotAuthorized('admin');

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$new_qcm_id = null;

// Récupération des filières et niveaux
$filieres = [];
$niveaux = [];

try {
    // Récupérer les filières
    $query = "SELECT Id_Fil, Lib_Fil FROM filieres ORDER BY Lib_Fil";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les niveaux
    $query = "SELECT Id_Niv, Lib_Niv FROM niveaux ORDER BY Id_Niv";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = __('database_error') . ": " . $e->getMessage();
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et assainissement des entrées
    $titre = $database->sanitize($_POST['titre']);
    $description = $database->sanitize($_POST['description']);
    $duree = intval($_POST['duree']);
    $filiere = !empty($_POST['filiere']) ? intval($_POST['filiere']) : null;
    $niveau = !empty($_POST['niveau']) ? intval($_POST['niveau']) : null;
    
    // Validation des données
    if (empty($titre) || empty($duree)) {
        $error = __('fill_required_fields');
    } elseif ($duree <= 0 || $duree > 240) { // Limite max : 4 heures
        $error = __('duration_range_error');
    } else {
        try {
            // Insérer le QCM dans la base de données
            $query = "INSERT INTO qcm (titre_qcm, description_qcm, duree, date_creation, id_fil, id_niv) 
                      VALUES (:titre, :description, :duree, NOW(), :filiere, :niveau)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':titre', $titre);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':duree', $duree);
            $stmt->bindParam(':filiere', $filiere);
            $stmt->bindParam(':niveau', $niveau);
            
            if ($stmt->execute()) {
                $new_qcm_id = $db->lastInsertId();
                $success = __('qcm_created_success');
            } else {
                $error = __('qcm_creation_error');
            }
        } catch (PDOException $e) {
            $error = __('database_error') . ": " . $e->getMessage();
        }
    }
}
?>

<h1><?php echo __('create_qcm'); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($new_qcm_id): ?>
    <div class="card">
        <p><?php echo __('add_questions_now'); ?></p>
        <a href="add_question.php?qcm_id=<?php echo $new_qcm_id; ?>" class="btn btn-success"><?php echo __('add_questions'); ?></a>
        <a href="qcm.php" class="btn"><?php echo __('back_to_qcm_list'); ?></a>
    </div>
<?php else: ?>
    <div class="card">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="titre"><?php echo __('qcm_title'); ?> *</label>
                <input type="text" class="form-control" id="titre" name="titre" required 
                       value="<?php echo isset($titre) ? $titre : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="description"><?php echo __('description'); ?></label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo isset($description) ? $description : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="duree"><?php echo __('duration_minutes'); ?> *</label>
                <input type="number" class="form-control" id="duree" name="duree" min="1" max="240" required 
                       value="<?php echo isset($duree) ? $duree : '30'; ?>">
            </div>
            
            <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label for="filiere"><?php echo __('major_optional'); ?></label>
                    <select class="form-control" id="filiere" name="filiere">
                        <option value=""><?php echo __('all_majors'); ?></option>
                        <?php foreach ($filieres as $fil): ?>
                            <option value="<?php echo $fil['Id_Fil']; ?>" 
                                    <?php echo (isset($filiere) && $filiere == $fil['Id_Fil']) ? 'selected' : ''; ?>>
                                <?php echo $fil['Lib_Fil']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label for="niveau"><?php echo __('level_optional'); ?></label>
                    <select class="form-control" id="niveau" name="niveau">
                        <option value=""><?php echo __('all_levels'); ?></option>
                        <?php foreach ($niveaux as $niv): ?>
                            <option value="<?php echo $niv['Id_Niv']; ?>" 
                                    <?php echo (isset($niveau) && $niveau == $niv['Id_Niv']) ? 'selected' : ''; ?>>
                                <?php echo $niv['Lib_Niv']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-success"><?php echo __('create_qcm'); ?></button>
                <a href="qcm.php" class="btn"><?php echo __('cancel'); ?></a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>