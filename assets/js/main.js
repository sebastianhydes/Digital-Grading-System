// RMU Grading System — Main JS

// Live grade preview on score input
(function () {
    const scoreInput = document.getElementById('score');
    if (!scoreInput) return;
    scoreInput.addEventListener('input', function () {
        const v = parseInt(this.value);
        const gradeEl = document.getElementById('preview-grade');
        const ptsEl   = document.getElementById('preview-pts');
        const boxEl   = document.getElementById('grade-preview-box');
        if (!gradeEl || !ptsEl || !boxEl) return;
        if (isNaN(v) || v < 0 || v > 100) {
            gradeEl.textContent = '—'; ptsEl.textContent = '—';
            gradeEl.className = 'gp-grade text-muted';
            return;
        }
        let grade, pts, cls;
        if      (v >= 80) { grade='A'; pts=4.0; cls='text-success'; }
        else if (v >= 70) { grade='B'; pts=3.0; cls='text-primary'; }
        else if (v >= 60) { grade='C'; pts=2.0; cls='text-warning'; }
        else if (v >= 50) { grade='D'; pts=1.0; cls='text-secondary'; }
        else              { grade='F'; pts=0.0; cls='text-danger'; }
        gradeEl.textContent = grade;
        gradeEl.className   = 'gp-grade ' + cls;
        ptsEl.textContent   = 'GPA Points: ' + pts.toFixed(1);
        boxEl.style.display = 'flex';
    });
})();

// Auto-dismiss alerts after 5s
document.querySelectorAll('.alert.auto-dismiss').forEach(function (el) {
    setTimeout(function () {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
        bsAlert.close();
    }, 5000);
});

// Confirm before delete / reject actions
document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
        if (!confirm(this.dataset.confirm)) e.preventDefault();
    });
});
