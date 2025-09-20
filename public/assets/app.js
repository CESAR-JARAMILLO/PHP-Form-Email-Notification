function updateCharCount() {
  const textarea = document.getElementById('message');
  const counter = document.getElementById('char-count');
  if (!textarea || !counter) return;
  const length = textarea.value.length;
  counter.textContent = `(${length}/10 minimum)`;
  counter.style.color = length >= 10 ? 'green' : 'red';
}

document.addEventListener('DOMContentLoaded', () => {
  updateCharCount();

  const textarea = document.getElementById('message');
  if (textarea) {
    textarea.addEventListener('input', updateCharCount);
  }

  const form = document.getElementById('contact-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      const ok = confirm('Are you sure you want to submit this message?');
      if (!ok) e.preventDefault();
    });
  }
});
