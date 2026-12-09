<?php
/* Admin: add, rename, reorder and remove boards. */
require __DIR__ . '/private/bootstrap.php';

$admin = kf_require_admin();
$errors = [];
$newName = '';
$newDescription = '';

/** Returns an error message, or null when the board details are fine. */
function kf_board_problem(string $name, string $description): ?string
{
    if (kf_len($name) < 2 || kf_len($name) > 80) {
        return 'Please give the board a name between 2 and 80 characters.';
    }
    if (kf_len($description) > 255) {
        return 'Please keep the description under 255 characters.';
    }
    return null;
}

if (kf_is_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $boardId = kf_int($_POST['board'] ?? null);

    if ($action === 'add') {
        $newName = kf_post('name');
        $newDescription = kf_post('description');
        if ($problem = kf_board_problem($newName, $newDescription)) {
            $errors[] = $problem;
        } else {
            $order = (int) kf_value('SELECT COALESCE(MAX(sort_order), 0) FROM kf_boards') + 10;
            kf_q('INSERT INTO kf_boards (name, description, sort_order, created_at) VALUES (?, ?, ?, ?)',
                [$newName, $newDescription, $order, kf_now()]);
            kf_redirect('admin-boards.php', ['done' => 'saved']);
        }
    } elseif ($action === 'save' && $boardId !== null) {
        $name = kf_post('name');
        $description = kf_post('description');
        $order = kf_int($_POST['sort_order'] ?? null) ?? 0;
        if ($problem = kf_board_problem($name, $description)) {
            $errors[] = $problem;
        } else {
            kf_q('UPDATE kf_boards SET name = ?, description = ?, sort_order = ? WHERE id = ?', [$name, $description, $order, $boardId]);
            kf_redirect('admin-boards.php', ['done' => 'saved']);
        }
    } elseif ($action === 'delete' && $boardId !== null) {
        if ((int) kf_value('SELECT COUNT(*) FROM kf_topics WHERE board_id = ?', [$boardId]) > 0) {
            $errors[] = 'Only empty boards can be removed. Move or remove its topics first.';
        } else {
            kf_q('DELETE FROM kf_boards WHERE id = ?', [$boardId]);
            kf_redirect('admin-boards.php', ['done' => 'saved']);
        }
    }
}

$boards = kf_rows('SELECT b.*, (SELECT COUNT(*) FROM kf_topics t WHERE t.board_id = b.id) AS topic_count FROM kf_boards b ORDER BY b.sort_order, b.id');

kf_header('Admin: boards', ['user' => $admin, 'active' => 'admin']);
?>
      <section class="kf-titlebar">
         <div>
            <h1>Admin</h1>
            <p class="kf-muted">Boards are shown in order from the lowest number to the highest.</p>
         </div>
      </section>
      <?= kf_admin_tabs('boards') ?>
      <?= kf_errors($errors) ?>

      <div class="kf-layout">
         <section class="kf-col-main">
            <h2 class="kf-section-title">Boards</h2>
<?php foreach ($boards as $board): ?>
            <form method="post" class="kf-panel kf-form kf-board-edit">
               <?= kf_csrf_field() ?>
               <input type="hidden" name="board" value="<?= (int) $board['id'] ?>">
               <div class="kf-board-edit-row">
                  <label class="kf-grow">Name
                     <input type="text" name="name" value="<?= e($board['name']) ?>" required maxlength="80">
                  </label>
                  <label class="kf-order">Order
                     <input type="number" name="sort_order" value="<?= (int) $board['sort_order'] ?>" step="1">
                  </label>
               </div>
               <label>Description
                  <input type="text" name="description" value="<?= e($board['description']) ?>" maxlength="255">
               </label>
               <div class="kf-actions">
                  <button type="submit" name="action" value="save" class="kf-btn kf-btn-sm">Save</button>
                  <span class="kf-muted kf-small"><?= e(kf_plural((int) $board['topic_count'], 'topic')) ?></span>
<?php if ((int) $board['topic_count'] === 0): ?>
                  <button type="submit" name="action" value="delete" class="kf-linkbtn kf-danger" formnovalidate data-confirm="Remove the board “<?= e($board['name']) ?>”?">Remove board</button>
<?php endif; ?>
               </div>
            </form>
<?php endforeach; ?>
         </section>

         <aside class="kf-col-side">
            <section class="kf-panel">
               <h2 class="kf-side-title">Add a board</h2>
               <form method="post" class="kf-form">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="action" value="add">
                  <label>Name
                     <input type="text" name="name" value="<?= e($newName) ?>" required maxlength="80">
                  </label>
                  <label>Description <span class="kf-optional">(optional)</span>
                     <input type="text" name="description" value="<?= e($newDescription) ?>" maxlength="255">
                  </label>
                  <button type="submit" class="kf-btn kf-btn-primary">Add board</button>
               </form>
            </section>
         </aside>
      </div>
<?php
kf_footer();
