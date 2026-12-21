const dialog = document.querySelector('#task-dialog');
const form = document.querySelector('#task-form');
const heading = document.querySelector('#dialog-heading');

document.querySelector('#new-task').addEventListener('click', () => {
  form.reset();
  heading.textContent = 'New task';
  dialog.showModal();
});

document.querySelectorAll('.edit').forEach((button) => {
  button.addEventListener('click', () => {
    const row = button.closest('tr');
    const [task, category, , priority, status, deadline] = row.cells;
    form.elements.title.value = task.firstChild.textContent.trim();
    form.elements.description.value = task.querySelector('.task-description').textContent;
    form.elements.category.value = category.textContent;
    form.elements.priority.value = priority.textContent;
    form.elements.status.value = status.querySelector('select').value;
    form.elements.deadline.value = deadline.querySelector('time')?.dateTime ?? '';
    form.elements.tags.value = row.dataset.tags;
    heading.textContent = 'Edit task';
    dialog.showModal();
  });
});
