<?php
/**
 * Admin Division Projects Manager - Manga Automobiles
 * Enterprise Edition
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/rbac_helper.php';

require_role(['admin', 'staff']);
require_permission('projects.manage');
$user = get_logged_in_user();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF Verification Failed.";
    } else {
        // ADD Project
        if (isset($_POST['add_project'])) {
            $title = sanitize_input($_POST['title'] ?? '');
            $description = sanitize_input($_POST['description'] ?? '');
            $division = sanitize_input($_POST['division'] ?? 'estate');
            $location = sanitize_input($_POST['location'] ?? '');
            $status = sanitize_input($_POST['status'] ?? 'completed');
            $completion_date = !empty($_POST['completion_date']) ? sanitize_input($_POST['completion_date']) : null;
            $image_url = handle_image_upload('image_file', 'https://images.unsplash.com/photo-1541888946425-d0fbb186a5b2?auto=format&fit=crop&w=800&q=80');

            if (empty($title)) $errors[] = "Title is required.";
            if (empty($division)) $errors[] = "Division is required.";

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO projects (title, description, division, location, completion_date, status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $description, $division, $location, $completion_date, $status, $image_url]);

                    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log->execute([$user['email'], "Created Division Project: " . $title, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                    set_flash_message('success', 'Project created successfully.');
                    redirect('manage-projects.php');
                } catch (Exception $e) {
                    error_log("Project Add Error: " . $e->getMessage());
                    $errors[] = "Failed to create project.";
                }
            }
        }

        // UPDATE Project
        if (isset($_POST['update_project'])) {
            $proj_id = intval($_POST['project_id'] ?? 0);
            $title = sanitize_input($_POST['title'] ?? '');
            $description = sanitize_input($_POST['description'] ?? '');
            $division = sanitize_input($_POST['division'] ?? 'estate');
            $location = sanitize_input($_POST['location'] ?? '');
            $status = sanitize_input($_POST['status'] ?? 'completed');
            $completion_date = !empty($_POST['completion_date']) ? sanitize_input($_POST['completion_date']) : null;
            $existing_image = sanitize_input($_POST['existing_image'] ?? '');

            $image_url = handle_image_upload('image_file', $existing_image);

            if (empty($title)) $errors[] = "Title is required.";
            if (empty($division)) $errors[] = "Division is required.";

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("UPDATE projects SET title = ?, description = ?, division = ?, location = ?, completion_date = ?, status = ?, image_url = ? WHERE id = ?");
                    $stmt->execute([$title, $description, $division, $location, $completion_date, $status, $image_url, $proj_id]);

                    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log->execute([$user['email'], "Updated Division Project ID: " . $proj_id . " (" . $title . ")", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                    set_flash_message('success', 'Project updated successfully.');
                    redirect('manage-projects.php');
                } catch (Exception $e) {
                    error_log("Project Update Error: " . $e->getMessage());
                    $errors[] = "Failed to update project.";
                }
            }
        }
        
        // DELETE Project
        if (isset($_POST['delete_project'])) {
            $proj_id = intval($_POST['project_id'] ?? 0);
            try {
                $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                $stmt->execute([$proj_id]);

                $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                $log->execute([$user['email'], "Deleted Project ID: " . $proj_id, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                set_flash_message('success', 'Project deleted successfully.');
                redirect('manage-projects.php');
            } catch (Exception $e) {
                error_log("Project Delete Error: " . $e->getMessage());
                $errors[] = "Failed to delete project.";
            }
        }
    }
}

// Fetch all projects
$projects = [];
try {
    $stmt = $pdo->query("SELECT * FROM projects ORDER BY id DESC");
    $projects = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = "Projects database table not initialized yet.";
    error_log("Project List Error: " . $e->getMessage());
}

$admin_page_title = 'Division Projects';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<?php echo display_flash_message(); ?>

<?php if (!empty($errors)): ?>
    <div class="mb-8 border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/20 p-4 rounded-r-md">
        <ul class="list-disc pl-5 text-xs text-rose-800 dark:text-rose-300 space-y-1">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- List All Projects -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm">
            <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-6">Corporate Division Projects</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs min-w-[500px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 font-semibold uppercase tracking-widest">
                            <th class="py-3 pr-4">Project</th>
                            <th class="py-3 px-4">Division</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 pl-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        <?php if (empty($projects)): ?>
                            <tr><td colspan="4" class="py-6 text-slate-400 text-center">No projects found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($projects as $proj): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/20 transition-colors">
                                    <td class="py-3 pr-4 flex items-center space-x-3">
                                        <img src="<?php echo htmlspecialchars(resolve_image_url($proj['image_url'] ?? 'assets/images/logo.png')); ?>" alt="Project cover" class="h-10 w-12 rounded-lg object-cover border border-slate-200 dark:border-slate-800 shrink-0">
                                        <div>
                                            <span class="font-bold text-slate-900 dark:text-white block"><?php echo htmlspecialchars($proj['title']); ?></span>
                                            <span class="text-[10px] text-slate-400 block"><?php echo htmlspecialchars($proj['location']); ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 font-bold uppercase text-amber-500 text-[10px]"><?php echo htmlspecialchars($proj['division']); ?></td>
                                    <td class="py-3 px-4"><span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"><?php echo htmlspecialchars($proj['status']); ?></span></td>
                                    <td class="py-3 pl-4 text-right space-x-2">
                                        <button type="button" onclick='openEditProjectModal(<?php echo json_encode($proj, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="text-amber-600 dark:text-amber-400 font-bold hover:underline text-[10px] inline-flex items-center">
                                            <i class="bi bi-pencil-square mr-1" aria-hidden="true"></i>Edit
                                        </button>

                                        <form action="manage-projects.php" method="POST" onsubmit="return confirm('Delete project?');" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="delete_project" value="1">
                                            <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                                            <button type="submit" class="text-rose-500 font-bold hover:underline text-[10px]"><i class="bi bi-trash mr-1" aria-hidden="true"></i>Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create Project Form Sidebar -->
    <div>
        <div class="bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm lg:sticky lg:top-24">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-6">Create New Project</h3>

            <form action="manage-projects.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="add_project" value="1">

                <div>
                    <label for="title" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Project Title</label>
                    <input type="text" id="title" name="title" required placeholder="e.g. 50-Hectare Mechanized Grain Farm" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label for="division" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Division</label>
                    <select id="division" name="division" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                        <option value="agriculture">Agriculture Advisory</option>
                        <option value="estate">Estate & Property Management</option>
                        <option value="environmental">Environmental Advisory</option>
                        <option value="development">Development Consults</option>
                    </select>
                </div>

                <div>
                    <label for="location" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Location</label>
                    <input type="text" id="location" name="location" required placeholder="e.g. Yola, Adamawa" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="status" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status</label>
                        <select id="status" name="status" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                            <option value="completed">Completed</option>
                            <option value="ongoing">Ongoing</option>
                            <option value="planning">In Planning</option>
                        </select>
                    </div>
                    <div>
                        <label for="completion_date" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Date</label>
                        <input type="date" id="completion_date" name="completion_date" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Description / Case Study</label>
                    <textarea id="description" name="description" rows="3" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"></textarea>
                </div>

                <div>
                    <label for="image_file" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Project Cover Image</label>
                    <input type="file" id="image_file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-amber-500 file:text-slate-950">
                </div>

                <button type="submit" class="w-full bg-amber-500 text-slate-950 font-bold uppercase tracking-wider text-xs py-3.5 rounded-xl hover:bg-amber-600 transition-colors shadow-md mt-4">
                    Create Project
                </button>
            </form>
        </div>
    </div>

</div>

<!-- Edit Project Modal -->
<div id="editProjectModal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 max-w-xl w-full shadow-2xl relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Division Project</h3>
                <p class="text-xs text-slate-400">Update project title, division, location, date, status, or cover image.</p>
            </div>
            <button type="button" onclick="closeEditProjectModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white" aria-label="Close modal" title="Close">
                <i class="bi bi-x-lg text-lg"></i>
            </button>
        </div>

        <form action="manage-projects.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="update_project" value="1">
            <input type="hidden" id="edit_project_id" name="project_id" value="">
            <input type="hidden" id="edit_existing_proj_image" name="existing_image" value="">

            <div>
                <label for="edit_proj_title" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Project Title</label>
                <input type="text" id="edit_proj_title" name="title" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_proj_division" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Division</label>
                    <select id="edit_proj_division" name="division" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                        <option value="agriculture">Agriculture Advisory</option>
                        <option value="estate">Estate & Property Management</option>
                        <option value="environmental">Environmental Advisory</option>
                        <option value="development">Development Consults</option>
                    </select>
                </div>
                <div>
                    <label for="edit_proj_location" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Location</label>
                    <input type="text" id="edit_proj_location" name="location" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_proj_status" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status</label>
                    <select id="edit_proj_status" name="status" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                        <option value="completed">Completed</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="planning">In Planning</option>
                    </select>
                </div>
                <div>
                    <label for="edit_proj_date" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Completion Date</label>
                    <input type="date" id="edit_proj_date" name="completion_date" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div>
                <label for="edit_proj_description" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Description / Case Study</label>
                <textarea id="edit_proj_description" name="description" rows="4" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"></textarea>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Project Cover Image</label>
                <input type="file" id="edit_proj_image_file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-amber-500 file:text-slate-950">
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="closeEditProjectModal()" class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-md">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditProjectModal(proj) {
    document.getElementById('edit_project_id').value = proj.id;
    document.getElementById('edit_proj_title').value = proj.title || '';
    document.getElementById('edit_proj_division').value = proj.division || 'estate';
    document.getElementById('edit_proj_location').value = proj.location || '';
    document.getElementById('edit_proj_status').value = proj.status || 'completed';
    document.getElementById('edit_proj_date').value = proj.completion_date || '';
    document.getElementById('edit_proj_description').value = proj.description || '';
    document.getElementById('edit_existing_proj_image').value = proj.image_url || '';
    
    document.getElementById('editProjectModal').classList.remove('hidden');
}

function closeEditProjectModal() {
    document.getElementById('editProjectModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
