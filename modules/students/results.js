document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('forge-delete-results');
    if (!form) return;
    const all = document.getElementById('forge-select-results');
    const boxes = Array.from(form.querySelectorAll('input[name="attempts[]"]'));
    if (all) all.addEventListener('change', () => boxes.forEach(box => { box.checked = all.checked; }));
    boxes.forEach(box => box.addEventListener('change', () => { if (all) { all.checked = boxes.every(b => b.checked); all.indeterminate = !all.checked && boxes.some(b => b.checked); } }));
    form.addEventListener('submit', function (event) {
        if (!(event.submitter && event.submitter.name === 'single_attempt') && !boxes.some(b => b.checked)) { event.preventDefault(); window.alert(forgeStudentResults.empty); return; }
        if (!window.confirm(forgeStudentResults.confirm)) event.preventDefault();
    });
});
