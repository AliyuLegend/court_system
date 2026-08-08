
// Toggle password visibility
function togglePassword(btn) {
  var input = btn.previousElementSibling;
  if (!input || input.type === 'button') {
    input = btn.parentElement.querySelector('input[type=password], input[type=text]');
  }
  if (input) {
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.querySelector('i').className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
  }
}

// Auto-dismiss alerts after 5s
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.alert.alert-dismissible').forEach(function(el) {
    setTimeout(function() {
      var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
      if (bsAlert) bsAlert.close();
    }, 5000);
  });

  // Activate tooltips
  document.querySelectorAll('[title]').forEach(function(el) {
    new bootstrap.Tooltip(el, { trigger: 'hover' });
  });

  // Confirm delete buttons
  document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(e) {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Dropzone drag-and-drop
  var dz = document.getElementById('dropzone');
  if (dz) {
    dz.addEventListener('dragover', function(e) { e.preventDefault(); dz.classList.add('border-warning'); });
    dz.addEventListener('dragleave', function() { dz.classList.remove('border-warning'); });
    dz.addEventListener('drop', function(e) {
      e.preventDefault(); dz.classList.remove('border-warning');
      var fi = document.getElementById('fileInput');
      if (fi && e.dataTransfer.files.length) {
        fi.files = e.dataTransfer.files;
        document.getElementById('fileName').textContent = '✓ ' + e.dataTransfer.files[0].name;
      }
    });
  }
});
