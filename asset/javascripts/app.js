document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var selector = button.getAttribute('data-toggle-password');
      var input = document.querySelector(selector);
      if (!input) return;

      var showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      button.textContent = showing ? 'Show' : 'Hide';
    });
  });

  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      var submit = form.querySelector('button[type="submit"]');
      if (!submit || submit.disabled) return;

      submit.dataset.originalText = submit.textContent;
      submit.textContent = 'Subiri...';
      submit.disabled = true;
    });
  });

  document.querySelectorAll('[data-count]').forEach(function (field) {
    var target = document.querySelector(field.getAttribute('data-count'));
    if (!target) return;

    var update = function () {
      target.textContent = field.value.length + ' characters';
    };

    field.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      var selector = button.getAttribute('data-copy');
      var input = document.querySelector(selector);
      if (!input || !navigator.clipboard) return;

      navigator.clipboard.writeText(input.value).then(function () {
        var oldText = button.textContent;
        button.textContent = 'Copied';
        setTimeout(function () {
          button.textContent = oldText;
        }, 1200);
      });
    });
  });
});
