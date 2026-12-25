// Any button with data-form opens that form, filled from its data-values.
document.querySelectorAll('[data-form]').forEach((button) => {
  button.addEventListener('click', () => {
    const name = button.dataset.form;
    const values = JSON.parse(button.dataset.values);
    const modal = document.getElementById(`${name}-modal`);
    const form = modal.querySelector('form');

    form.reset();
    form.elements.id.value = '';
    for (const [key, value] of Object.entries(values)) {
      const field = form.elements[key];
      if (field && key !== 'csrf' && key !== 'action') {
        field.value = value ?? '';
      }
    }

    modal.querySelector('.modal-title').textContent = `${Number(values.id) ? 'Edit' : 'Add'} ${name}`;
    const alert = modal.querySelector('.alert');
    alert.textContent = button.dataset.error ?? '';
    alert.hidden = !button.dataset.error;

    bootstrap.Modal.getOrCreateInstance(modal).show();
  });
});

document.querySelectorAll('.modal').forEach((modal) => {
  modal.addEventListener('shown.bs.modal', () => modal.querySelector('input:not([type=hidden])').focus());
});

document.getElementById('open-on-load')?.click();
