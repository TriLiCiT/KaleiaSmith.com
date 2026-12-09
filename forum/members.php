<?php
/* Everyone in the community, so members can find and get to know each other. */
require __DIR__ . '/private/bootstrap.php';

const KF_MEMBERS_PER_PAGE = 60;

$user = kf_require_login();

$total = (int) kf_value('SELECT COUNT(*) FROM kf_users WHERE is_disabled = 0');
$pages = max(1, (int) ceil($total / KF_MEMBERS_PER_PAGE));
$page = min(kf_page(), $pages);

$members = kf_rows(
    'SELECT u.id, u.display_name, u.role, u.relation, u.bio, u.created_at,
            (SELECT COUNT(*) FROM kf_posts p WHERE p.user_id = u.id) AS post_count
       FROM kf_users u
      WHERE u.is_disabled = 0
      ORDER BY u.display_name
      LIMIT ' . KF_MEMBERS_PER_PAGE . ' OFFSET ' . (($page - 1) * KF_MEMBERS_PER_PAGE)
);

kf_header('Members', ['user' => $user, 'active' => 'members']);
?>
      <section class="kf-titlebar">
         <div>
            <h1>Members</h1>
            <p class="kf-muted"><?= e(kf_plural($total, 'person', 'people')) ?> in Kaleia's community.</p>
         </div>
      </section>

      <ul class="kf-member-grid">
<?php foreach ($members as $member): ?>
         <li class="kf-panel kf-member-card">
            <?= kf_avatar($member, 'lg') ?>
            <div>
               <h2><?= kf_member_link((int) $member['id'], $member['display_name']) ?><?= kf_role_badge($member['role']) ?></h2>
<?php if ($member['relation'] !== ''): ?>
               <p class="kf-relation"><?= e($member['relation']) ?></p>
<?php endif; ?>
<?php if (!empty($member['bio'])): ?>
               <p class="kf-bio-snippet"><?= e(kf_excerpt($member['bio'], 110)) ?></p>
<?php endif; ?>
               <p class="kf-muted kf-small">Joined <?= kf_time($member['created_at'], true) ?> · <?= e(kf_plural((int) $member['post_count'], 'post')) ?></p>
            </div>
         </li>
<?php endforeach; ?>
      </ul>
      <?= kf_pagination($page, $pages, 'members.php') ?>
<?php
kf_footer();
