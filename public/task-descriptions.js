const descriptions = new Map();

function updateToggle(description) {
  const toggle = descriptions.get(description);
  if (description.classList.contains('is-collapsed')) {
    toggle.hidden = description.scrollHeight <= description.clientHeight + 1;
  }
}

const descriptionObserver = new ResizeObserver(entries => {
  for (const { target } of entries) {
    updateToggle(target);
  }
});

document.querySelectorAll('.task-description').forEach((description, index) => {
  description.id = 'task-description-' + index;
  description.classList.add('is-collapsed');

  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'description-toggle';
  toggle.textContent = 'See more';
  toggle.setAttribute('aria-controls', description.id);
  toggle.setAttribute('aria-expanded', 'false');
  description.after(toggle);
  descriptions.set(description, toggle);

  toggle.addEventListener('click', () => {
    const expanded = description.classList.toggle('is-collapsed') === false;
    toggle.textContent = expanded ? 'See less' : 'See more';
    toggle.setAttribute('aria-expanded', String(expanded));
    updateToggle(description);
  });

  updateToggle(description);
  descriptionObserver.observe(description);
});
