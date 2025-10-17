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
$qcms = [];

// Traitement des filtres/recherche si soumis
$search = isset($_GET['search']) ? $database->sanitize($_GET['search']) : '';
$filter_filiere = isset($_GET['filiere']) ? intval($_GET['filiere']) : 0;
$filter_niveau = isset($_GET['niveau']) ? intval($_GET['niveau']) : 0;

// Récupérer toutes les filières et niveaux pour les filtres déroulants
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
    
    // Construire la requête avec les filtres
    $query = "SELECT q.*, f.Lib_Fil, n.Lib_Niv, 
                   (SELECT COUNT(*) FROM questions WHERE id_qcm = q.id_qcm) as nb_questions,
                   (SELECT COUNT(*) FROM tentatives_qcm WHERE id_qcm = q.id_qcm) as nb_tentatives
              FROM qcm q
              LEFT JOIN filieres f ON q.id_fil = f.Id_Fil
              LEFT JOIN niveaux n ON q.id_niv = n.Id_Niv
              WHERE 1=1 ";
    
    $params = [];
    
    if (!empty($search)) {
        $query .= "AND (q.titre_qcm LIKE :search OR q.description_qcm LIKE :search) ";
        $search_param = "%$search%";
        $params[':search'] = $search_param;
    }
    
    if (!empty($filter_filiere)) {
        $query .= "AND (q.id_fil = :filiere OR q.id_fil IS NULL) ";
        $params[':filiere'] = $filter_filiere;
    }
    
    if (!empty($filter_niveau)) {
        $query .= "AND (q.id_niv = :niveau OR q.id_niv IS NULL) ";
        $params[':niveau'] = $filter_niveau;
    }
    
    $query .= "ORDER BY q.date_creation DESC";
    
    $stmt = $db->prepare($query);
    
    // Lier les paramètres
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $qcms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = __("database_error") . ": " . $e->getMessage();
}
?>

<h1><?php echo __("manage_qcm"); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <h2><?php echo __("filters"); ?></h2>
    <form method="get" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="search"><?php echo __("search"); ?></label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="<?php echo __("search_qcm_placeholder"); ?>" 
                       value="<?php echo $search; ?>">
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="filiere"><?php echo __("department"); ?></label>
                <select class="form-control" id="filiere" name="filiere">
                    <option value=""><?php echo __("all_departments"); ?></option>
                    <?php foreach($filieres as $filiere): ?>
                    <option value="<?php echo $filiere['Id_Fil']; ?>" 
                            <?php echo ($filter_filiere == $filiere['Id_Fil']) ? 'selected' : ''; ?>>
                        <?php echo $filiere['Lib_Fil']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="niveau"><?php echo __("level"); ?></label>
                <select class="form-control" id="niveau" name="niveau">
                    <option value=""><?php echo __("all_levels"); ?></option>
                    <?php foreach($niveaux as $niveau): ?>
                    <option value="<?php echo $niveau['Id_Niv']; ?>" 
                            <?php echo ($filter_niveau == $niveau['Id_Niv']) ? 'selected' : ''; ?>>
                        <?php echo $niveau['Lib_Niv']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <button type="submit" class="btn"><?php echo __("filter"); ?></button>
        <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="btn"><?php echo __("reset"); ?></a>
    </form>
</div>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h2><?php echo __("qcm_list"); ?></h2>
        <a href="add_qcm.php" class="btn btn-success"><?php echo __("create_qcm"); ?></a>
    </div>
    
    <?php if (!empty($qcms)): ?>
        <table>
            <tr>
                <th>ID</th>
                <th><?php echo __("qcm_title"); ?></th>
                <th><?php echo __("description"); ?></th>
                <th><?php echo __("duration"); ?></th>
                <th><?php echo __("department"); ?></th>
                <th><?php echo __("level"); ?></th>
                <th><?php echo __("questions"); ?></th>
                <th><?php echo __("attempts"); ?></th>
                <th><?php echo __("creation_date"); ?></th>
                <th><?php echo __("actions"); ?></th>
            </tr>
            <?php foreach ($qcms as $qcm): ?>
                <tr>
                    <td><?php echo $qcm['id_qcm']; ?></td>
                    <td><?php echo $qcm['titre_qcm']; ?></td>
                    <td><?php echo $qcm['description_qcm']; ?></td>
                    <td><?php echo $qcm['duree_minutes']; ?> min</td>
                    <td><?php echo $qcm['Lib_Fil'] ?? __("all"); ?></td>
                    <td><?php echo $qcm['Lib_Niv'] ?? __("all"); ?></td>
                    <td><?php echo $qcm['nb_questions']; ?></td>
                    <td><?php echo $qcm['nb_tentatives']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($qcm['date_creation'])); ?></td>
                    <td>
                        <a href="edit_qcm.php?id=<?php echo $qcm['id_qcm']; ?>" class="btn btn-warning"><?php echo __("edit"); ?></a>
                        <a href="add_question.php?qcm_id=<?php echo $qcm['id_qcm']; ?>" class="btn"><?php echo __("add_questions"); ?></a>
                        <a href="delete_qcm.php?id=<?php echo $qcm['id_qcm']; ?>" class="btn btn-danger" 
                           onclick="return confirm('<?php echo __("confirm_delete_qcm"); ?>');"><?php echo __("delete"); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><strong><?php echo __("total"); ?>:</strong> <?php echo count($qcms); ?> <?php echo __("QCM(s)"); ?></p>
    <?php else: ?>
        <p><?php echo __("no_qcm_found"); ?></p>
    <?php endif; ?>
</div>

<?php include_once '../includes/footer.php'; ?>
