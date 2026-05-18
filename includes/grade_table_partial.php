<?php
/**
 * Reusable grade table partial.
 * Expects $grades array from a JOIN of grades + courses + users.
 * Optional $showStudent, $showLecturer, $showActions booleans.
 */
$showStudent  = $showStudent  ?? true;
$showLecturer = $showLecturer ?? false;
$showActions  = $showActions  ?? false;
?>
<div class="table-responsive">
<table class="table">
  <thead>
    <tr>
      <?php if ($showStudent):  ?><th>Student</th><?php endif; ?>
      <th>Course</th>
      <th>Code</th>
      <th>Score</th>
      <th>Grade</th>
      <th>GPA Pts</th>
      <th>Semester</th>
      <th>Status</th>
      <?php if ($showLecturer): ?><th>Uploaded by</th><?php endif; ?>
      <?php if ($showActions):  ?><th>Actions</th><?php endif; ?>
    </tr>
  </thead>
  <tbody>
  <?php if (!empty($grades)): ?>
    <?php foreach ($grades as $g): ?>
    <tr>
      <?php if ($showStudent): ?><td><?= sanitize($g['student_name'] ?? '—') ?></td><?php endif; ?>
      <td><?= sanitize($g['course_name']) ?></td>
      <td><code><?= sanitize($g['course_code']) ?></code></td>
      <td><?= htmlspecialchars($g['score']) ?></td>
      <td><?= gradeBadge($g['grade']) ?></td>
      <td><?= number_format($g['gpa_points'], 1) ?></td>
      <td><?= sanitize($g['semester']) ?></td>
      <td><?= statusBadge($g['status']) ?></td>
      <?php if ($showLecturer): ?><td><?= sanitize($g['lecturer_name'] ?? '—') ?></td><?php endif; ?>
      <?php if ($showActions && isset($g['id'])): ?>
      <td>
        <a href="<?= BASE_URL ?>/lecturer/edit_grade.php?id=<?= (int)$g['id'] ?>"
           class="btn btn-sm btn-outline-warning <?= $g['status']==='approved'?'disabled':'' ?>">
          <i class="bi bi-pencil"></i>
        </a>
      </td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr><td colspan="10">
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>No records found.</p>
      </div>
    </td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
