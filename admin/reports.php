<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

// Grade distribution
$distStmt = $db->query("
    SELECT grade, COUNT(*) as cnt
    FROM grades WHERE status='approved'
    GROUP BY grade ORDER BY FIELD(grade,'A','B','C','D','F')
");
$distribution = $distStmt->fetchAll();
$totalApproved = array_sum(array_column($distribution, 'cnt'));

// Average GPA overall
$avgGPA = $db->query("SELECT AVG(gpa_points) FROM grades WHERE status='approved'")->fetchColumn();

// Top courses by avg score
$topCourses = $db->query("
    SELECT c.course_name, c.course_code,
           AVG(g.score) as avg_score, COUNT(g.id) as count,
           AVG(g.gpa_points) as avg_gpa
    FROM grades g JOIN courses c ON g.course_id=c.id
    WHERE g.status='approved'
    GROUP BY c.id ORDER BY avg_score DESC LIMIT 8
")->fetchAll();

// Pass/fail
$passCount = $db->query("SELECT COUNT(*) FROM grades WHERE status='approved' AND score >= 50")->fetchColumn();
$failCount = $db->query("SELECT COUNT(*) FROM grades WHERE status='approved' AND score < 50")->fetchColumn();

renderHeader('Reports', 'admin');
renderNav('admin', BASE_URL . '/admin/reports.php');
?>
<div class="page-title">Academic Reports</div>
<div class="page-sub">System-wide analytics — approved results only</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-success bg-opacity-10"><i class="bi bi-graph-up text-success"></i></div>
      <div class="stat-val text-success"><?= number_format($avgGPA ?? 0, 2) ?></div>
      <div class="stat-label">Average GPA</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary bg-opacity-10"><i class="bi bi-check2 text-primary"></i></div>
      <div class="stat-val"><?= $totalApproved ?></div>
      <div class="stat-label">Approved Grades</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-success bg-opacity-10"><i class="bi bi-trophy text-success"></i></div>
      <div class="stat-val text-success"><?= $totalApproved > 0 ? round($passCount/$totalApproved*100) : 0 ?>%</div>
      <div class="stat-label">Pass Rate</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-danger bg-opacity-10"><i class="bi bi-exclamation-circle text-danger"></i></div>
      <div class="stat-val text-danger"><?= $totalApproved > 0 ? round($failCount/$totalApproved*100) : 0 ?>%</div>
      <div class="stat-label">Fail Rate</div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header">Grade Distribution</div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Grade</th><th>Range</th><th>Count</th><th>%</th><th>GPA Pts</th></tr></thead>
          <tbody>
            <?php
            $scale = ['A'=>['80–100',4.0],'B'=>['70–79',3.0],'C'=>['60–69',2.0],'D'=>['50–59',1.0],'F'=>['0–49',0.0]];
            $distMap = array_column($distribution, 'cnt', 'grade');
            foreach ($scale as $g => [$range, $pts]):
              $cnt = $distMap[$g] ?? 0;
              $pct = $totalApproved > 0 ? round($cnt/$totalApproved*100) : 0;
            ?>
            <tr>
              <td><?= gradeBadge($g) ?></td>
              <td><?= $range ?></td>
              <td><?= $cnt ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:6px">
                  <div style="flex:1;height:6px;background:#f0f0f0;border-radius:3px;overflow:hidden">
                    <div style="width:<?=$pct?>%;height:100%;background:<?=['A'=>'#198754','B'=>'#0d6efd','C'=>'#ffc107','D'=>'#6c757d','F'=>'#dc3545'][$g]?>"></div>
                  </div>
                  <span style="font-size:11px;min-width:28px"><?=$pct?>%</span>
                </div>
              </td>
              <td><?= $pts ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header">Course Performance</div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Course</th><th>Code</th><th>Students</th><th>Avg Score</th><th>Avg GPA</th></tr></thead>
          <tbody>
            <?php if ($topCourses): foreach ($topCourses as $c): ?>
            <tr>
              <td style="font-size:13px"><?= sanitize($c['course_name']) ?></td>
              <td><code><?= sanitize($c['course_code']) ?></code></td>
              <td><?= $c['count'] ?></td>
              <td>
                <?= number_format($c['avg_score'], 1) ?>
                <div style="width:60px;height:4px;background:#f0f0f0;border-radius:2px;display:inline-block;margin-left:4px;vertical-align:middle">
                  <div style="width:<?= min(100, round($c['avg_score'])) ?>%;height:100%;background:#0d6efd;border-radius:2px"></div>
                </div>
              </td>
              <td><?= number_format($c['avg_gpa'], 2) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5"><div class="empty-state"><i class="bi bi-bar-chart"></i><p>No data yet.</p></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
